<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductDetailResource;
use App\Http\Resources\ProductResource;
use App\Jobs\IncrementProductViewJob;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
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
            $query->where('name', 'like', '%'.$request->search.'%');
        }

        $products = $query->paginate(20);

        return ProductResource::collection($products);
    }

    /**
     * Get trending products (most viewed)
     */
    public function trending(): AnonymousResourceCollection
    {
        $products = Cache::remember('products.trending', 300, function () {
            return Product::with(['category', 'variants.prices.store', 'images'])
                ->active()
                ->orderBy('view_count', 'desc')
                ->limit(8)
                ->get();
        });

        return ProductResource::collection($products);
    }

    /**
     * Get products with recent price drops
     */
    public function priceDrops(): AnonymousResourceCollection
    {
        $products = Cache::remember('products.price-drops', 300, function () {
            return Product::with(['category', 'variants.prices.store', 'images'])
                ->active()
                ->whereHas('variants.prices', function ($query) {
                    $query->whereNotNull('original_price')
                        ->whereColumn('price', '<', 'original_price')
                        ->where('last_checked_at', '>=', now()->subMonth()); // change to subday in prod
                })
                ->limit(8)
                ->get();
        });

        return ProductResource::collection($products);
    }

    /**
     * Get popular products by category slug
     */
    public function popularByCategory(string $slug): AnonymousResourceCollection
    {
        $products = Cache::remember("products.popular.category.{$slug}", 300, function () use ($slug) {
            return Product::with(['category', 'variants.prices.store', 'images'])
                ->active()
                ->whereHas('category', function ($query) use ($slug) {
                    // Get products from this category or its subcategories
                    $query->where('slug', $slug)
                        ->orWhereHas('parent', function ($q) use ($slug) {
                            $q->where('slug', $slug);
                        });
                })
                ->orderBy('view_count', 'desc')
                ->limit(20)
                ->get();
        });

        return ProductResource::collection($products);
    }

    /**
     * Get single product with all details
     *
     * @response ProductDetailResource
     */
    public function show(string $slug): ProductDetailResource
    {
        $product = Cache::remember("product.detail.{$slug}", 600, function () use ($slug) {
            return Product::with([
                'category:id,name,slug',
                'variants' => fn ($q) => $q->select(['id', 'product_id', 'name', 'sku', 'attributes']),
                'variants.prices' => fn ($q) => $q->with(['store:id,name,logo_url', 'currency:id,code,symbol'])
                    ->where('is_available', true)
                    ->orderBy('price', 'asc'),
                'images' => fn ($q) => $q->orderBy('sort_order'),
            ])
                ->where('slug', $slug)
                ->active()
                ->firstOrFail();
        });

        dispatch(new IncrementProductViewJob($product->id));

        return new ProductDetailResource($product);
    }
}
