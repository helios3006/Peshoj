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
        $query = Product::with(['category', 'prices.store', 'images'])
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
            return Product::with(['category', 'prices.store', 'images'])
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
            return Product::with(['category', 'prices.store', 'images'])
                ->active()
                ->whereHas('prices', function ($query) {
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
            return Product::with(['category', 'prices.store', 'images'])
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
 * Search and filter products with Meilisearch.
    *
    * @return array{
    * products: \Illuminate\Http\Resources\Json\AnonymousResourceCollection<\App\Http\Resources\ProductResource>,
    * filters: array<string, array<string, int>>,
    * total: int
    * }
    */
    public function search(Request $request)
    {
        $query = $request->get('query', '');

        // 1. Get filterable attributes from your config or a hardcoded list
        $facetAttributes = config('scout.meilisearch.index-settings.products.filterableAttributes', ['brand', 'ram', 'storage', 'color']);

        // 2. Perform the search using Scout
        $results = Product::search($query, function ($meilisearch, $query, $options) use ($request, $facetAttributes) {
                $options['facets'] = $facetAttributes;

                $filterStatements = [];

                foreach ($facetAttributes as $facet) {
                    // Check if the request has this filter (e.g., ?brand[]=Apple)
                    if ($request->has($facet)) {
                        $values = (array) $request->input($facet);
                        
                        // Wrap each value in quotes and join with OR
                        // Result: (brand = "Apple" OR brand = "Samsung")
                        $formattedValues = array_map(fn($v) => "$facet = \"$v\"", $values);
                        $filterStatements[] = '(' . implode(' OR ', $formattedValues) . ')';
                    }
                }

                // Handle Price separately if needed
                if ($request->filled('price_min')) {
                    $filterStatements[] = "lowest_price >= " . (float) $request->price_min;
                }
                if ($request->filled('price_max')) {
                    $filterStatements[] = "lowest_price <= " . (float) $request->price_max;
                }

                // Join everything with AND
                if (!empty($filterStatements)) {
                    $options['filter'] = implode(' AND ', $filterStatements);
                }

                return $meilisearch->search($query, $options);
            })->raw();

        $ids = collect($results['hits'])->pluck('id')->values()->all();

        if (empty($ids)) {
            return response()->json([
                'products' => ProductResource::collection([]),
                'filters'  => $results['facetDistribution'],
                'total'    => $results['estimatedTotalHits'],
            ]);
        }

        // 2. Fetch the full models from DB with necessary relationships to avoid N+1 queries
        // We use ->orderByRaw to maintain the ranking order returned by Meilisearch
        $products = Product::with(['category', 'prices'])
            ->whereIn('id', $ids)
            ->orderByRaw("FIELD(id, " . implode(',', $ids) . ")")
            ->get();
            
        return response()->json([
            'products' => ProductResource::collection($products),
            'filters'  => $results['facetDistribution'],
            'total'    => $results['estimatedTotalHits'],
        ]);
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
                'prices' => fn ($q) => $q->with(['store:id,name,logo_url', 'currency:id,code,symbol'])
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
