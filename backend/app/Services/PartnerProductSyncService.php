<?php

namespace App\Services;

use App\DataTransferObjects\PartnerProductData;
use App\Models\Category;
use App\Models\Currency;
use App\Models\PriceHistory;
use App\Models\Product;
use App\Models\ProductPrice;
use App\Models\Store;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Throwable;

/**
 * Upserts partner API/webhook product data into the same products /
 * product_prices schema scraper/price_scraper/db_injector.py writes to, so
 * partner-fed and scraped products merge into one catalog instead of
 * creating duplicates. Mirrors its slug-based dedup and
 * price-history-on-change logic; deliberately does not replicate its fuzzy
 * title-matching fallback or image-download pipeline, which are
 * scraper-specific concerns not needed for a partner feed that already
 * sends stable SKUs.
 */
class PartnerProductSyncService
{
    /**
     * @param  Collection<int, PartnerProductData>  $items
     * @return array{inserted: int, updated: int, skipped: int}
     */
    public function sync(Store $store, Collection $items): array
    {
        $stats = ['inserted' => 0, 'updated' => 0, 'skipped' => 0];

        foreach ($items as $item) {
            try {
                $action = $this->upsertOne($store, $item);
                $stats[$action]++;
            } catch (Throwable) {
                $stats['skipped']++;
            }
        }

        return $stats;
    }

    private function upsertOne(Store $store, PartnerProductData $item): string
    {
        $category = Category::firstOrCreate(
            ['slug' => $item->categorySlug],
            ['name' => $item->categorySlug, 'is_active' => true, 'order' => 0]
        );

        $currency = Currency::firstOrCreate(
            ['code' => $item->currencyCode],
            ['name' => $item->currencyCode, 'symbol' => $item->currencyCode, 'exchange_rate' => 1, 'is_active' => true]
        );

        $slug = Str::slug(mb_substr($item->title, 0, 200));

        $product = Product::where('slug', $slug)->first();
        $isNewProduct = $product === null;

        if ($isNewProduct) {
            $product = Product::create([
                'name' => $item->title,
                'slug' => $slug,
                'description' => $item->description,
                'category_id' => $category->id,
                'brand' => $item->brand,
                'sku' => $item->sku,
                'is_active' => true,
                'view_count' => 0,
            ]);
        } else {
            $product->update(array_filter([
                'category_id' => $category->id,
                'brand' => $item->brand,
            ], fn ($value) => $value !== null));
        }

        $this->upsertPrice($store, $product, $currency, $item);

        return $isNewProduct ? 'inserted' : 'updated';
    }

    private function upsertPrice(Store $store, Product $product, Currency $currency, PartnerProductData $item): void
    {
        $stockStatus = $item->inStock ? 'in_stock' : 'out_of_stock';

        $price = ProductPrice::where('product_id', $product->id)
            ->where('store_id', $store->id)
            ->first();

        if ($price === null) {
            ProductPrice::create([
                'product_id' => $product->id,
                'store_id' => $store->id,
                'currency_id' => $currency->id,
                'price' => $item->price,
                'original_price' => $item->originalPrice,
                'product_url' => $item->productUrl,
                'description' => $item->description,
                'stock_status' => $stockStatus,
                'condition' => 'new',
                'is_available' => $item->inStock,
                'last_checked_at' => now(),
            ]);

            return;
        }

        $oldPrice = (float) $price->price;

        $price->update([
            'currency_id' => $currency->id,
            'price' => $item->price,
            'original_price' => $item->originalPrice,
            'product_url' => $item->productUrl,
            'description' => $item->description,
            'stock_status' => $stockStatus,
            'is_available' => $item->inStock,
            'last_checked_at' => now(),
        ]);

        if ($oldPrice !== $item->price) {
            PriceHistory::create([
                'product_price_id' => $price->id,
                'price' => $item->price,
                'original_price' => $item->originalPrice,
                'stock_status' => $stockStatus,
                'recorded_at' => now(),
            ]);
        }
    }
}
