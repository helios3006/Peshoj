<?php

namespace App\Console\Commands;

use App\Models\Category;
use App\Models\Product;
use App\Services\TranslationService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Bulk-translates product names (and optionally AI descriptions) into English.
 *
 * Like products:generate-descriptions, every call costs real Anthropic spend
 * across a ~76k product catalog, so an explicit scope (--limit or --all) is
 * required rather than silently running unbounded on first use.
 *
 * The scraper pipeline calls this with a --limit after each cycle to pick up
 * newly scraped products; see scraper/entrypoint.sh.
 */
class TranslateProducts extends Command
{
    protected $signature = 'products:translate
        {--category= : Only process this category slug}
        {--limit= : Max number of products to process}
        {--all : Process every untranslated product, no limit (real API cost/time — use deliberately)}
        {--force : Re-translate products that already have a translation}
        {--descriptions : Also translate ai_description blocks (much slower: one API call per product)}
        {--delay-ms=200 : Delay between API calls, in milliseconds}';

    protected $description = 'Translate product names and AI descriptions into English via TranslationService.';

    public function handle(TranslationService $translator): int
    {
        $limitOption = $this->option('limit');
        $all = (bool) $this->option('all');

        if ($limitOption === null && ! $all) {
            $this->error('Pass --limit=N to process a bounded batch, or --all to process every untranslated product (real API cost/time).');

            return self::FAILURE;
        }

        $query = Product::query()->orderBy('id');

        if (! $this->option('force')) {
            $query->whereNull('translated_at');
        }

        if ($categorySlug = $this->option('category')) {
            $category = Category::query()->where('slug', $categorySlug)->first();
            if (! $category) {
                $this->error("Category '{$categorySlug}' not found.");

                return self::FAILURE;
            }
            $query->where('category_id', $category->id);
        }

        // Same limit/chunkById caveat as products:generate-descriptions —
        // chunkById manages its own "where id > X" paging and does not
        // compose with a limit() set beforehand, so the two cases are
        // handled as separate explicit paths.
        $limit = $limitOption !== null ? (int) $limitOption : null;
        $total = $limit !== null ? min($limit, $query->count()) : $query->count();

        if ($total === 0) {
            $this->info('No untranslated products found — nothing to do.');

            return self::SUCCESS;
        }

        $withDescriptions = (bool) $this->option('descriptions');
        $this->info("Translating {$total} product(s)".($withDescriptions ? ' including AI descriptions' : '').'...');

        $bar = $this->output->createProgressBar($total);
        $bar->start();

        $delayMicroseconds = max(0, (int) $this->option('delay-ms')) * 1000;
        $translated = 0;
        $failed = 0;

        $processBatch = function (iterable $products) use (
            $translator, $bar, $delayMicroseconds, $withDescriptions, &$translated, &$failed
        ): void {
            /** @var list<Product> $batch */
            $batch = is_array($products) ? array_values($products) : iterator_to_array($products, false);

            [$batchTranslated, $batchFailed] = $this->translateBatch($translator, $batch, $withDescriptions);
            $translated += $batchTranslated;
            $failed += $batchFailed;

            $bar->advance(count($batch));

            if ($delayMicroseconds > 0) {
                usleep($delayMicroseconds);
            }
        };

        $batchSize = TranslationService::NAME_BATCH_SIZE;

        if ($limit !== null) {
            foreach ($query->limit($limit)->get()->chunk($batchSize) as $chunk) {
                $processBatch($chunk);
            }
        } else {
            $query->chunkById($batchSize, $processBatch);
        }

        $bar->finish();
        $this->newLine();
        $this->info("Done: {$translated} translated, {$failed} failed.");

        return self::SUCCESS;
    }

    /**
     * Translate one batch of products and persist the results.
     *
     * @param  list<Product>  $products
     * @return array{0: int, 1: int} [translated, failed]
     */
    private function translateBatch(TranslationService $translator, array $products, bool $withDescriptions): array
    {
        if ($products === []) {
            return [0, 0];
        }

        $translated = 0;
        $failed = 0;

        try {
            $names = collect($products)->mapWithKeys(
                fn (Product $product) => [$product->id => $product->name]
            );

            $results = $translator->translateNames($names);

            // Description translations are one blocking Anthropic call per
            // product — run all of them here, before the transaction opens,
            // so the transaction only ever holds DB writes. Doing this inside
            // DB::transaction() would keep row locks on `products` open
            // across the cumulative network latency of up to
            // NAME_BATCH_SIZE sequential API calls.
            $translatedDescriptions = [];
            if ($withDescriptions) {
                foreach ($products as $product) {
                    if (! filled($product->ai_description)) {
                        continue;
                    }

                    try {
                        $translatedDescriptions[$product->id] = $translator
                            ->translateAiDescription($product->ai_description);
                    } catch (Throwable $e) {
                        // A failed description must not cost us the name
                        // translation we already paid for.
                        $this->newLine();
                        $this->warn("Description translation failed for [{$product->id}]: {$e->getMessage()}");
                    }
                }
            }

            // One UPDATE per product but a single transaction per batch:
            // 40 individual autocommits per batch is what makes a 76k-row
            // pass slow on the DB side, not the API call.
            DB::transaction(function () use ($products, $results, $translatedDescriptions, &$translated, &$failed) {
                foreach ($products as $product) {
                    $english = $results->get($product->id);

                    if ($english === null) {
                        $failed++;

                        continue;
                    }

                    $attributes = [
                        'name_en' => $english,
                        'translated_at' => now(),
                    ];

                    if (isset($translatedDescriptions[$product->id])) {
                        $attributes['ai_description_en'] = $translatedDescriptions[$product->id];
                    }

                    $product->update($attributes);
                    $translated++;
                }
            });
        } catch (Throwable $e) {
            $count = count($products);
            $this->newLine();
            $this->warn("Batch failed ({$count} products): {$e->getMessage()}");

            return [0, $count];
        }

        return [$translated, $failed];
    }
}
