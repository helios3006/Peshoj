<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductDetailResource;
use App\Http\Resources\ProductResource;
use App\Jobs\IncrementProductViewJob;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;

class ProductController extends Controller
{
    /**
     * Get all products with filters
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Product::with(['category', 'variants.prices.store', 'images'])
            ->active();

        // Filter by category
        if ($request->has('category')) {
            $query->whereHas('category', function ($q) use ($request) {
                $q->where('slug', $request->category);
            });
        }

        // Filter by brand
        if ($request->has('brand')) {
            $query->where('brand', $request->brand);
        }

        // Search by name
        if ($request->has('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }

        $products = $query->paginate(20);

        return ProductResource::collection($products);
    }

    /**
     * Get trending products (most viewed)
     */
    public function trending(): AnonymousResourceCollection
    {
        $products = Product::with(['category', 'variants.prices.store', 'images'])
            ->active()
            ->orderBy('view_count', 'desc')
            ->limit(8)
            ->get();

        return ProductResource::collection($products);
    }

    /**
     * Get products with recent price drops
     */
    public function priceDrops(): AnonymousResourceCollection
    {
        // Get products with price drops in last 24 hours
        $products = Product::with(['category', 'variants.prices.store', 'images'])
            ->active()
            ->whereHas('variants.prices', function ($query) {
                $query->whereNotNull('original_price')
                    ->whereColumn('price', '<', 'original_price')
                    ->where('last_checked_at', '>=', now()->subMonth()); //change to subday in prod
            })
            ->limit(8)
            ->get();

        \Log::info('Price drops query executed', ['count' => $products->count()]);

        return ProductResource::collection($products);
    }

    /**
     * Get single product with all details
     */
    // app/Http/Controllers/Api/ProductController.php
    public function show(string $slug): ProductDetailResource
    {
        $product = Cache::remember("product.detail.{$slug}", 600, function () use ($slug) {
            return Product::with([
                'category:id,name,slug',
                'variants' => function ($query) {
                    $query->select(['id', 'product_id', 'name', 'sku', 'attributes']);
                },
                'variants.prices' => function ($query) {
                    $query->with(['store:id,name,logo_url', 'currency:id,code,symbol'])
                        ->where('is_available', true)
                        ->orderBy('price', 'asc')
                        ->select(['id', 'product_variant_id', 'store_id', 'currency_id', 'price', 'original_price', 'stock_status', 'condition', 'product_url', 'last_checked_at']);
                },
                'images' => function ($query) {
                    $query->select(['id', 'product_id', 'url', 'alt_text', 'is_primary', 'sort_order'])
                        ->orderBy('sort_order');
                },
            ])
                ->where('slug', $slug)
                ->active()
                ->firstOrFail();
        });

        // Increment view count asynchronously (non-blocking)
        dispatch(new IncrementProductViewJob($product->id));

        return new ProductDetailResource($product);
    }


}
