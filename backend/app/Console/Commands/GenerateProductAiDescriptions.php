<?php

namespace App\Console\Commands;

use App\Models\Category;
use App\Models\Product;
use App\Services\ProductCopywriterService;
use Illuminate\Console\Command;
use Throwable;

/**
 * Bulk-generates AI product descriptions (see ProductCopywriterService),
 * the same call the Filament "Gjenero përshkrim me AI" admin action makes
 * for a single product — this is the catalog-wide equivalent.
 *
 * Every call costs real time and Anthropic API spend, and the catalog is
 * ~76k products, so an explicit scope (--limit or --all) is required
 * rather than silently running unbounded on first use.
 */
class GenerateProductAiDescriptions extends Command
{
    protected $signature = 'products:generate-descriptions
        {--category= : Only process this category slug}
        {--limit= : Max number of products to process}
        {--all : Process every eligible product, no limit (real API cost/time — use deliberately)}
        {--force : Regenerate even products that already have an ai_description}
        {--delay-ms=200 : Delay between API calls, in milliseconds}';

    protected $description = 'Bulk-generate AI descriptions for products via ProductCopywriterService.';

    public function handle(ProductCopywriterService $copywriter): int
    {
        $limitOption = $this->option('limit');
        $all = (bool) $this->option('all');

        if ($limitOption === null && ! $all) {
            $this->error('Pass --limit=N to process a bounded batch, or --all to process every eligible product (real API cost/time).');

            return self::FAILURE;
        }

        $query = Product::query()->orderBy('id');

        if (! $this->option('force')) {
            $query->whereNull('ai_description');
        }

        if ($categorySlug = $this->option('category')) {
            $category = Category::where('slug', $categorySlug)->first();
            if (! $category) {
                $this->error("Category '{$categorySlug}' not found.");

                return self::FAILURE;
            }
            $query->where('category_id', $category->id);
        }

        // Eloquent's count()/chunkById() don't reliably compose with a
        // prior limit() (chunkById manages its own "where id > X" paging
        // and can run past a limit set beforehand) — so the bounded and
        // unbounded cases are handled as two separate, explicit paths
        // rather than trying to combine limit() with chunking.
        $limit = $limitOption !== null ? (int) $limitOption : null;
        $total = $limit !== null ? min($limit, $query->count()) : $query->count();

        if ($total === 0) {
            $this->info('No eligible products found — nothing to do.');

            return self::SUCCESS;
        }

        $this->info("Generating AI descriptions for {$total} product(s)...");
        $bar = $this->output->createProgressBar($total);
        $bar->start();

        $delayMicroseconds = max(0, (int) $this->option('delay-ms')) * 1000;
        $generated = 0;
        $failed = 0;

        $processOne = function (Product $product) use ($copywriter, $bar, $delayMicroseconds, &$generated, &$failed) {
            try {
                $aiDescription = $copywriter->generate($product);
                $product->update([
                    'ai_description' => $aiDescription,
                    'ai_description_generated_at' => now(),
                ]);
                $generated++;
            } catch (Throwable $e) {
                $failed++;
                $this->newLine();
                $this->warn("Failed for product [{$product->id}] {$product->name}: {$e->getMessage()}");
            }

            $bar->advance();

            if ($delayMicroseconds > 0) {
                usleep($delayMicroseconds);
            }
        };

        if ($limit !== null) {
            foreach ($query->limit($limit)->get() as $product) {
                $processOne($product);
            }
        } else {
            $query->chunkById(50, function ($products) use ($processOne) {
                foreach ($products as $product) {
                    $processOne($product);
                }
            });
        }

        $bar->finish();
        $this->newLine();
        $this->info("Done: {$generated} generated, {$failed} failed.");

        return self::SUCCESS;
    }
}
