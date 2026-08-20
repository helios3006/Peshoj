<?php

namespace App\Console\Commands;

use App\Contracts\ProductCopywriter;
use App\Exceptions\GeminiQuotaExhaustedException;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Console\Command;
use Throwable;

/**
 * Generates marketing copy and clean titles for products via Claude/Anthropic API.
 *
 * Every call generates a structured AI description and clean canonical title
 * (containing only product type/name, brand, and model) stored in
 * products.ai_description.
 */
class GenerateProductDescriptions extends Command
{
    protected $signature = 'products:generate-descriptions
        {--category= : Only process this category slug}
        {--limit= : Max number of products to process}
        {--all : Process every product without an AI description, no limit (real API cost/time — use deliberately)}
        {--force : Re-generate descriptions for products that already have one}
        {--delay-ms=200 : Delay between API calls, in milliseconds}
        {--shard= : Process only rows where id % N == I, given as "I/N" (e.g. "0/4") — run N instances with I=0..N-1 concurrently}';

    protected $description = 'Generate AI marketing descriptions and clean titles for products via ProductCopywriterService.';

    public function handle(ProductCopywriter $copywriter): int
    {
        $limitOption = $this->option('limit');
        $all = (bool) $this->option('all');

        if ($limitOption === null && ! $all) {
            $this->error('Pass --limit=N to process a bounded batch, or --all to process every product without an AI description (real API cost/time).');

            return self::FAILURE;
        }

        $query = Product::query()
            ->with(['category', 'prices.store'])
            ->orderBy('id');

        if (! $this->option('force')) {
            $query->whereNull('ai_description_generated_at');
        }

        if ($categorySlug = $this->option('category')) {
            $category = Category::query()->where('slug', $categorySlug)->first();
            if (! $category) {
                $this->error("Category '{$categorySlug}' not found.");

                return self::FAILURE;
            }
            $query->where('category_id', $category->id);
        }

        if ($shardOption = $this->option('shard')) {
            if (! preg_match('/^(\d+)\/(\d+)$/', $shardOption, $matches)) {
                $this->error('Invalid --shard value — expected "I/N", e.g. "0/4".');

                return self::FAILURE;
            }
            [, $index, $count] = $matches;
            if ((int) $index >= (int) $count) {
                $this->error('Invalid --shard value — I must be less than N.');

                return self::FAILURE;
            }
            $query->whereRaw('id % ? = ?', [(int) $count, (int) $index]);
        }

        $limit = $limitOption !== null ? (int) $limitOption : null;
        $total = $limit !== null ? min($limit, $query->count()) : $query->count();

        if ($total === 0) {
            $this->info('No products found needing descriptions — nothing to do.');

            return self::SUCCESS;
        }

        $this->info("Generating descriptions for {$total} product(s)...");

        $bar = $this->output->createProgressBar($total);
        $bar->start();

        $delayMicroseconds = max(0, (int) $this->option('delay-ms')) * 1000;
        $generated = 0;
        $failed = 0;
        $quotaExhausted = false;

        // Returns false to signal "stop the whole run" — used for the daily
        // quota wall, which persists for hours, so grinding through every
        // remaining product (each failing the same way) wastes an entire
        // batch's worth of time for nothing.
        $processProduct = function (Product $product) use ($copywriter, $bar, $delayMicroseconds, &$generated, &$failed, &$quotaExhausted): bool {
            try {
                $copy = $copywriter->generate($product);

                $product->update([
                    'ai_description' => $copy,
                    'ai_description_generated_at' => now(),
                ]);

                $generated++;
            } catch (GeminiQuotaExhaustedException $e) {
                $quotaExhausted = true;
                $this->newLine();
                $this->error("Daily API quota exhausted — stopping early: {$e->getMessage()}");

                return false;
            } catch (Throwable $e) {
                $failed++;
                $this->newLine();
                $this->warn("Failed product [{$product->id}] {$product->name}: {$e->getMessage()}");
            }

            $bar->advance();

            if ($delayMicroseconds > 0) {
                usleep($delayMicroseconds);
            }

            return true;
        };

        if ($limit !== null) {
            foreach ($query->limit($limit)->get() as $product) {
                if (! $processProduct($product)) {
                    break;
                }
            }
        } else {
            $query->chunkById(100, function ($products) use ($processProduct) {
                foreach ($products as $product) {
                    if (! $processProduct($product)) {
                        return false;
                    }
                }

                return true;
            });
        }

        $bar->finish();
        $this->newLine();
        $this->info("Done: {$generated} generated, {$failed} failed.");

        return $quotaExhausted ? self::FAILURE : self::SUCCESS;
    }
}
