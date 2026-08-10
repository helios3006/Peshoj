<?php

namespace App\Console\Commands;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductSlugRedirect;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Regenerates a product's slug from its cleaned display name (see
 * Product::getDisplayNameAttribute()) whenever the raw scraped name
 * contains a listing-condition marker the slug shouldn't carry — e.g.
 * "samsung-s25-ultra-used" -> "samsung-s25-ultra". The old slug is kept
 * resolvable via a permanent redirect (see ProductSlugRedirect,
 * ProductController::show()) so existing links never 404.
 */
class RegenerateProductSlugs extends Command
{
    protected $signature = 'products:regenerate-slugs
        {--category= : Only process this category slug}
        {--limit= : Max number of products to process}
        {--force : Actually write the changes (default is a dry run)}';

    protected $description = 'Regenerate product slugs from cleaned display names, recording redirects from the old slugs.';

    public function handle(): int
    {
        $dryRun = ! $this->option('force');

        if ($dryRun) {
            $this->warn('DRY RUN — no changes will be written. Pass --force to actually regenerate slugs.');
        }

        $query = Product::query()->orderBy('id');

        if ($categorySlug = $this->option('category')) {
            $category = Category::where('slug', $categorySlug)->first();
            if (! $category) {
                $this->error("Category '{$categorySlug}' not found.");

                return self::FAILURE;
            }
            $query->where('category_id', $category->id);
        }

        // Cheap SQL pre-filter so we don't have to load the entire catalog
        // into memory just to compute display_name for every row — only
        // titles that could plausibly contain a condition marker are
        // fetched, then verified precisely in PHP below.
        $query->where(function ($q) {
            foreach (Product::NAME_CONDITION_MARKERS as $marker) {
                $q->orWhere('name', 'like', "%({$marker})%")
                    ->orWhere('name', 'like', "%[{$marker}]%");
            }
        });

        $limit = $this->option('limit') !== null ? (int) $this->option('limit') : null;

        $candidates = $query->get()
            ->filter(fn (Product $p) => $p->display_name !== $p->name);

        if ($limit !== null) {
            $candidates = $candidates->take($limit);
        }

        if ($candidates->isEmpty()) {
            $this->info('No products need a slug regenerated — nothing to do.');

            return self::SUCCESS;
        }

        $this->info("Regenerating slugs for {$candidates->count()} product(s)...");
        $bar = $this->output->createProgressBar($candidates->count());
        $bar->start();

        $regenerated = 0;

        foreach ($candidates as $product) {
            $oldSlug = $product->slug;
            $newSlug = $this->uniqueSlugFor($product);

            $this->line("\n[{$product->id}] {$oldSlug} -> {$newSlug}");

            if (! $dryRun) {
                DB::transaction(function () use ($product, $oldSlug, $newSlug) {
                    $product->update(['slug' => $newSlug]);
                    ProductSlugRedirect::create([
                        'old_slug' => $oldSlug,
                        'product_id' => $product->id,
                    ]);
                });
                $regenerated++;
            }

            $bar->advance();
        }

        $bar->finish();
        $this->newLine();

        $suffix = $dryRun ? ' (dry run — nothing written).' : '.';
        $this->info("Done: {$candidates->count()} candidate(s) found, {$regenerated} regenerated{$suffix}");

        return self::SUCCESS;
    }

    /**
     * A slug derived from the product's display name, disambiguated with a
     * numeric suffix if it collides with an existing product slug or a
     * previously-retired one (redirects are unique too, since a brand-new
     * slug must never shadow an old URL that still needs to resolve).
     */
    private function uniqueSlugFor(Product $product): string
    {
        // Unlike the scraper's Python slugify() (which turns any run of
        // non-alphanumeric characters into a hyphen), Laravel's Str::slug()
        // deletes characters outside its dictionary — including "/" —
        // rather than hyphenating them, so "6/128GB" collapses to "6128gb"
        // instead of "6-128gb". Converting "/" to a space first keeps the
        // word boundary and matches the existing slug style in the catalog.
        $base = Str::slug(str_replace('/', ' ', $product->display_name));
        $slug = $base;
        $suffix = 2;

        while (
            Product::where('slug', $slug)->where('id', '!=', $product->id)->exists()
            || ProductSlugRedirect::where('old_slug', $slug)->exists()
        ) {
            $slug = "{$base}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }
}
