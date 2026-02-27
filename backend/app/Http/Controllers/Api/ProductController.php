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
use Meilisearch\Client as MeilisearchClient;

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
    * price_ranges: array{min: float, max: float},
    * total: int,
    * current_page: int,
    * per_page: int,
    * last_page: int,
    * has_more: bool
    * }
    */
    public function search(Request $request, MeilisearchClient $meilisearch)
    {
        $query = $request->get('q', '');
        $sort = $request->get('sort', 'popular'); // Default to popular
        $page = max(1, (int) $request->get('page', 1));
        $perPage = min(48, max(12, (int) $request->get('per_page', 24))); // Between 12-48, default 24
        $indexName = (new Product())->searchableAs();
        $facetAttributes = config('scout.meilisearch.index-settings.products.filterableAttributes', ['brand', 'ram', 'storage', 'color']);

        // Convert sort parameter to Meilisearch sort syntax
        $sortAttribute = match($sort) {
            'price_asc' => ['lowest_price:asc'],
            'price_desc' => ['lowest_price:desc'],
            'newest' => ['created_at:desc'],
            'name_asc' => ['name:asc'],
            'name_desc' => ['name:desc'],
            'popular' => ['view_count:desc'],
            default => ['view_count:desc'], // Default to popular
        };

        // 1. Create a simple Proxy Class to bypass SDK fluent method limitations
        // This allows us to use 'facetStats' even if setFacetStats() doesn't exist.
        $makeQuery = function (array $params) {
            return new class($params) {
                public function __construct(public array $params) {}
                public function toArray(): array { return $this->params; }
            };
        };

        $multiSearchQueries = [];

        // 2. Main Search Query (All filters applied)
        $filterString = $this->buildFilterString($request, $facetAttributes);

        $multiSearchQueries[] = $makeQuery([
            'indexUid' => $indexName,
            'q' => $query,
            'filter' => $filterString,
            'facets' => array_merge($facetAttributes, ['lowest_price']),
            'sort' => $sortAttribute,
            'limit' => 1000, // Get more hits to calculate accurate price range
        ]);

        // 2b. Get price range for the entire category (unfiltered except for category)
        $categoryOnlyFilter = null;
        if ($request->filled('category_id')) {
            $categoryOnlyFilter = "category_id = " . (int) $request->category_id;
        }
        $multiSearchQueries[] = $makeQuery([
            'indexUid' => $indexName,
            'q' => $query,
            'filter' => $categoryOnlyFilter,
            'facets' => ['lowest_price'],
            'limit' => 1000,
        ]);

        // 2c. Get ALL possible facet values (unfiltered except for category) to show disabled options
        $multiSearchQueries[] = $makeQuery([
            'indexUid' => $indexName,
            'q' => '',
            'filter' => $categoryOnlyFilter,
            'facets' => $facetAttributes,
            'limit' => 0,
        ]);

        // 3. Disjunctive Facet Queries (One per facet)
        // We run these with limit 0 because we only want the facet counts
        foreach ($facetAttributes as $facet) {
            $multiSearchQueries[] = $makeQuery([
                'indexUid' => $indexName,
                'q' => $query,
                'filter' => $this->buildFilterString($request, $facetAttributes, $facet),
                'facets' => [$facet],
                'limit' => 0,
                'attributesToRetrieve' => ['id'],
            ]);
        }

        // 4. Execute ONE request for everything
        $responses = $meilisearch->multiSearch($multiSearchQueries);

        // 5. Parse Results
        $mainResults = $responses['results'][0];
        $priceRangeResults = $responses['results'][1];
        $allFacetsResults = $responses['results'][2];
        $facetResponses = array_slice($responses['results'], 3);

        $facetDistributions = [];
        foreach ($facetAttributes as $index => $facet) {
            // Get all possible values for this facet
            $allValues = $allFacetsResults['facetDistribution'][$facet] ?? [];

            // Get available values with current filters (excluding this facet)
            $availableValues = $facetResponses[$index]['facetDistribution'][$facet] ?? [];

            // Merge: all values with their counts, setting unavailable ones to 0
            $mergedFacets = [];
            foreach ($allValues as $value => $count) {
                $mergedFacets[$value] = $availableValues[$value] ?? 0;
            }

            $facetDistributions[$facet] = $mergedFacets;
        }

        unset($facetDistributions['lowest_price'], $facetDistributions['category_id']);

        // 6. Calculate price ranges from the category-only query (unfiltered)
        $categoryPrices = collect($priceRangeResults['hits'])->pluck('lowest_price')->filter()->values();
        $priceRanges = [
            'min' => $categoryPrices->min() ?? 0,
            'max' => $categoryPrices->max() ?? 0,
        ];

        // 7. Hydrate Models from Database with Pagination
        $ids = collect($mainResults['hits'])->pluck('id')->values()->all();

        if (empty($ids)) {
            return response()->json([
                'products' => [],
                'filters' => $facetDistributions,
                'price_ranges' => $priceRanges,
                'total' => 0,
                'current_page' => $page,
                'per_page' => $perPage,
                'last_page' => 1,
                'has_more' => false,
            ]);
        }

        $total = count($ids);
        $offset = ($page - 1) * $perPage;
        $displayIds = array_slice($ids, $offset, $perPage);

        if (empty($displayIds)) {
            return response()->json([
                'products' => [],
                'filters' => $facetDistributions,
                'price_ranges' => $priceRanges,
                'total' => $total,
                'current_page' => $page,
                'per_page' => $perPage,
                'last_page' => (int) ceil($total / $perPage),
                'has_more' => false,
            ]);
        }

        $products = Product::with(['category', 'prices'])
            ->whereIn('id', $displayIds)
            ->orderByRaw("FIELD(id, " . implode(',', $displayIds) . ")")
            ->get();

        $lastPage = (int) ceil($total / $perPage);

        return response()->json([
            'products' => ProductResource::collection($products),
            'filters' => $facetDistributions,
            'price_ranges' => $priceRanges,
            'total' => $total,
            'current_page' => $page,
            'per_page' => $perPage,
            'last_page' => $lastPage,
            'has_more' => $page < $lastPage,
        ]);
    }

    /**
     * Helper to build the Meilisearch filter string.
     * Supports multi-select (OR) within a facet and (AND) between facets.
     */
    private function buildFilterString(Request $request, array $facetAttributes, $excludeFacet = null): ?string
    {
        $statements = [];

        // Category filter
        if ($request->filled('category_id')) {
            $statements[] = "category_id = " . (int) $request->category_id;
        }

        foreach ($facetAttributes as $facet) {
            if ($facet === $excludeFacet) continue;

            if ($request->has($facet)) {
                $values = (array) $request->input($facet);
                // Result: (brand = "Apple" OR brand = "Samsung")
                $formatted = array_map(fn($v) => "$facet = \"$v\"", $values);
                $statements[] = '(' . implode(' OR ', $formatted) . ')';
            }
        }

        // Range filters for price
        if ($request->filled('price_min')) {
            $statements[] = "lowest_price >= " . (float) $request->price_min;
        }
        if ($request->filled('price_max')) {
            $statements[] = "lowest_price <= " . (float) $request->price_max;
        }

        return !empty($statements) ? implode(' AND ', $statements) : null;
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
