<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PriceHistoryPointResource;
use App\Http\Resources\ProductDetailResource;
use App\Http\Resources\ProductResource;
use App\Models\Category;
use App\Models\PriceHistory;
use App\Models\Product;
use App\Models\ProductPrice;
use App\Models\ProductSlugRedirect;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Cache;
use Meilisearch\Client as MeilisearchClient;

class ProductController extends Controller
{
    /**
     * Columns needed for listing views: ProductResource::display_name reads
     * name/name_en/ai_description/ai_description_en, so all four must be
     * selected here even though only `name` displays without an AI title —
     * a narrower select silently drops the AI-generated title on every list
     * that specifies one (trending, price drops, discounts, category, search).
     *
     * @var list<string>
     */
    private const LIST_COLUMNS = [
        'id', 'name', 'name_en', 'slug', 'brand', 'category_id',
        'view_count', 'is_active', 'created_at', 'ai_description', 'ai_description_en',
    ];

    /**
     * Get all products with filters
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Product::with(['category', 'prices', 'images'])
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
    public function trending(Request $request): AnonymousResourceCollection
    {
        $page = max(1, (int) $request->get('page', 1));
        $perPage = min(48, max(12, (int) $request->get('per_page', 24)));

        $products = Product::with([
            'category:id,name,slug',
            'prices' => fn ($q) => $q->select(['id', 'product_id', 'price', 'original_price', 'store_id']),
            'images' => fn ($q) => $q->select(['id', 'product_id', 'url', 'is_primary', 'sort_order'])
                ->where('is_primary', true)->orderBy('sort_order'),
        ])
            ->select(self::LIST_COLUMNS)
            ->active()
            ->orderBy('view_count', 'desc')
            ->paginate($perPage, ['*'], 'page', $page);

        return ProductResource::collection($products);
    }

    /**
     * Get products with recent price drops
     */
    public function priceDrops(): AnonymousResourceCollection
    {
        $products = Cache::remember('products.price-drops', 300, function () {
            return Product::with([
                'category:id,name,slug',
                'prices' => fn ($q) => $q->select(['id', 'product_id', 'price', 'original_price', 'store_id']),
                'images' => fn ($q) => $q->select(['id', 'product_id', 'url', 'is_primary', 'sort_order'])
                    ->where('is_primary', true)->orderBy('sort_order'),
            ])
                ->select(self::LIST_COLUMNS)
                ->active()
                ->whereHas('prices', function ($query) {
                    $query->where('is_on_sale', true)
                        ->where('last_checked_at', '>=', now()->subMonth()); // change to subday in prod
                })
                ->limit(8)
                ->get();
        });

        return ProductResource::collection($products);
    }

    /**
     * Get products with the highest discount percentage
     */
    public function topDiscounts(Request $request): AnonymousResourceCollection
    {
        $page = max(1, (int) $request->get('page', 1));
        $perPage = min(48, max(12, (int) $request->get('per_page', 24)));

        $products = Product::with([
            'category:id,name,slug',
            'prices' => fn ($q) => $q->select(['id', 'product_id', 'price', 'original_price', 'store_id']),
            'images' => fn ($q) => $q->select(['id', 'product_id', 'url', 'is_primary', 'sort_order'])
                ->where('is_primary', true)->orderBy('sort_order'),
        ])
            ->select(self::LIST_COLUMNS)
            ->active()
            ->whereHas('prices', function ($q) {
                $q->where('is_on_sale', true)->where('is_available', true);
            })
            ->orderByDesc(
                ProductPrice::selectRaw('MAX((original_price - price) / original_price * 100)')
                    ->whereColumn('product_id', 'products.id')
                    ->where('is_on_sale', true)
                    ->where('is_available', true)
            )
            ->paginate($perPage, ['*'], 'page', $page);

        return ProductResource::collection($products);
    }

    /**
     * Get popular products by category slug.
     * Includes all descendant categories. Falls back to ancestors if the subtree has no products.
     */
    public function popularByCategory(string $slug): AnonymousResourceCollection
    {
        $products = Cache::remember("products.popular.category.{$slug}", 3600, function () use ($slug) {
            $category = Category::where('slug', $slug)->first();
            if (! $category) {
                return collect();
            }

            $listWith = [
                'category:id,name,slug',
                'prices' => fn ($q) => $q->select(['id', 'product_id', 'price', 'original_price', 'store_id']),
                'images' => fn ($q) => $q->select(['id', 'product_id', 'url', 'is_primary', 'sort_order'])
                    ->where('is_primary', true)->orderBy('sort_order'),
            ];
            $listSelect = self::LIST_COLUMNS;

            $categoryIds = array_merge([$category->id], Category::allDescendantIdsFor($category->id));
            $found = Product::with($listWith)
                ->select($listSelect)
                ->active()
                ->whereIn('category_id', $categoryIds)
                ->orderBy('view_count', 'desc')
                ->limit(20)
                ->get();

            // If the subtree has no products, walk up ancestors until we find some
            $parentId = $category->parent_id;
            while ($found->isEmpty() && $parentId !== null) {
                $ancestor = Category::find($parentId);
                if (! $ancestor) {
                    break;
                }
                $ancestorIds = array_merge([$ancestor->id], Category::allDescendantIdsFor($ancestor->id));
                $found = Product::with($listWith)
                    ->select($listSelect)
                    ->active()
                    ->whereIn('category_id', $ancestorIds)
                    ->orderBy('view_count', 'desc')
                    ->limit(20)
                    ->get();
                $parentId = $ancestor->parent_id;
            }

            return $found;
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
        $indexName = (new Product)->searchableAs();
        $facetAttributes = config('scout.meilisearch.index-settings.products.filterableAttributes', ['brand', 'ram', 'storage', 'color']);

        // Convert sort parameter to Meilisearch sort syntax
        $sortAttribute = match ($sort) {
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
            return new class($params)
            {
                public function __construct(public array $params) {}

                public function toArray(): array
                {
                    return $this->params;
                }
            };
        };

        // Pre-compute once — reused in every buildFilterString call and categoryOnlyFilter
        $expandedCategoryIds = [];
        if ($request->filled('category_id')) {
            $expandedCategoryIds = $this->expandCategoryIds(
                array_filter(array_map('intval', (array) $request->input('category_id')))
            );
        }

        $multiSearchQueries = [];

        // 2. Main Search Query (All filters applied)
        $filterString = $this->buildFilterString($request, $facetAttributes, null, $expandedCategoryIds);

        $multiSearchQueries[] = $makeQuery([
            'indexUid' => $indexName,
            'q' => $query,
            'filter' => $filterString,
            'facets' => array_merge($facetAttributes, ['lowest_price']),
            'sort' => $sortAttribute,
            'limit' => 1000, // Get more hits to calculate accurate price range
        ]);

        // 2b. Get price range for the active category products (excluding inactive products)
        $categoryOnlyFilter = 'is_active = true';
        if (! empty($expandedCategoryIds)) {
            $categoryPart = count($expandedCategoryIds) === 1
                ? "category_id = {$expandedCategoryIds[0]}"
                : '('.implode(' OR ', array_map(fn ($id) => "category_id = $id", $expandedCategoryIds)).')';
            $categoryOnlyFilter = "is_active = true AND {$categoryPart}";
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
                'filter' => $this->buildFilterString($request, $facetAttributes, $facet, $expandedCategoryIds),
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

        unset($facetDistributions['lowest_price'], $facetDistributions['category_id'], $facetDistributions['is_active']);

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

        $products = Product::with([
            'category:id,name,slug',
            'prices' => fn ($q) => $q->select(['id', 'product_id', 'price', 'original_price', 'store_id']),
            'images' => fn ($q) => $q->select(['id', 'product_id', 'url', 'is_primary', 'sort_order'])
                ->where('is_primary', true)->orderBy('sort_order'),
        ])
            ->select(self::LIST_COLUMNS)
            ->whereIn('id', $displayIds)
            ->active()
            ->orderByRaw('FIELD(id, '.implode(',', $displayIds).')')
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
     * Expand category IDs to include all descendants AND all ancestors.
     * This ensures browsing any level of the hierarchy shows relevant products
     * even when leaves have no products directly assigned.
     *
     * @param  array<int>  $ids
     * @return array<int>
     */
    private function expandCategoryIds(array $ids): array
    {
        $expanded = $ids;
        foreach ($ids as $id) {
            $expanded = array_merge($expanded, Category::allDescendantIdsFor($id));
        }

        return array_values(array_unique($expanded));
    }

    /**
     * Helper to build the Meilisearch filter string.
     * Supports multi-select (OR) within a facet and (AND) between facets.
     *
     * @param  array<int>  $expandedCategoryIds  Pre-computed descendant IDs (avoids recomputing per call)
     */
    private function buildFilterString(Request $request, array $facetAttributes, mixed $excludeFacet = null, array $expandedCategoryIds = []): string
    {
        $statements = ['is_active = true'];

        // Category filter — use pre-computed expanded IDs
        if (! empty($expandedCategoryIds)) {
            $statements[] = count($expandedCategoryIds) === 1
                ? "category_id = {$expandedCategoryIds[0]}"
                : '('.implode(' OR ', array_map(fn ($id) => "category_id = $id", $expandedCategoryIds)).')';
        }

        foreach ($facetAttributes as $facet) {
            // category_id is handled above with descendant expansion — never treat as a plain facet
            if ($facet === $excludeFacet || $facet === 'category_id') {
                continue;
            }

            if ($request->has($facet)) {
                $values = (array) $request->input($facet);
                // Result: (brand = "Apple" OR brand = "Samsung")
                $formatted = array_map(fn ($v) => "$facet = \"$v\"", $values);
                $statements[] = '('.implode(' OR ', $formatted).')';
            }
        }

        // Range filters for price
        if ($request->filled('price_min')) {
            $statements[] = 'lowest_price >= '.(float) $request->price_min;
        }
        if ($request->filled('price_max')) {
            $statements[] = 'lowest_price <= '.(float) $request->price_max;
        }

        return implode(' AND ', $statements);
    }

    /**
     * Get single product with all details
     *
     * @response ProductDetailResource
     */
    public function show(string $slug): ProductDetailResource
    {
        $product = Cache::remember("product.detail.{$slug}", 600, function () use ($slug) {
            $query = fn () => Product::with([
                'category:id,name,slug',
                'prices' => fn ($q) => $q->with(['store:id,name,logo_url', 'currency:id,code,symbol'])
                    ->orderBy('price', 'asc'),
                'images' => fn ($q) => $q->orderBy('sort_order'),
            ])->active();

            $product = $query()->where('slug', $slug)->first();

            if ($product === null) {
                // Slugs are regenerated when a product's display name
                // changes (see RegenerateProductSlugs) — an old URL should
                // still resolve to the same product rather than 404ing.
                $redirect = ProductSlugRedirect::where('old_slug', $slug)->first();
                if ($redirect !== null) {
                    $product = $query()->where('id', $redirect->product_id)->first();
                }
            }

            if ($product === null) {
                throw new ModelNotFoundException;
            }

            return $product;
        });

        $product->increment('view_count');
        $product->setRelation('variants', $this->loadVariants($product));

        return new ProductDetailResource($product);
    }

    /**
     * Sibling products that are the same base model as $product but a
     * different SKU (storage/color/size) — e.g. the other capacities/colors
     * of "iPhone 17 Pro" once "iPhone 17 Pro 256GB Silver" is on screen.
     * Deliberately keyed off the AI-generated clean title (see
     * Product::getDisplayNameAttribute / ProductCopywriterService), which
     * already strips exactly the storage/color/RAM clutter that would
     * otherwise make an exact-title match miss every variant — the merge
     * command's fuzzy matcher is a much heavier, deliberately-conservative
     * tool built to decide "same listing, merge the rows," not "same model
     * line, worth cross-linking," so it isn't reused here. A product with no
     * AI title yet simply shows no variants rather than guessing from the
     * raw scraped name.
     *
     * @return \Illuminate\Support\Collection<int, Product>
     */
    private function loadVariants(Product $product): \Illuminate\Support\Collection
    {
        $isEnglish = app()->getLocale() === 'en';
        $titleField = $isEnglish ? 'ai_description_en' : 'ai_description';
        $cleanTitle = trim((string) ($product->{$titleField}['title'] ?? ''));

        if ($cleanTitle === '' || $product->brand === null) {
            return collect();
        }

        return Product::with([
            'category:id,name,slug',
            // Full price rows (not a narrow select) plus store — each
            // variant renders as its own store-price row via
            // ProductVariantResource, same shape as the main price list.
            'prices' => fn ($q) => $q->with('store:id,name,logo_url')->orderBy('price', 'asc'),
            'images' => fn ($q) => $q->select(['id', 'product_id', 'url', 'is_primary', 'sort_order'])
                ->where('is_primary', true)->orderBy('sort_order'),
        ])
            ->select(self::LIST_COLUMNS)
            ->active()
            ->where('category_id', $product->category_id)
            ->where('brand', $product->brand)
            ->where("{$titleField}->title", $cleanTitle)
            ->where('id', '!=', $product->id)
            ->whereHas('prices')
            ->orderBy('id')
            ->limit(12)
            ->get();
    }

    /**
     * Get the product's price history, as the lowest price recorded across all
     * stores per day, for use in a price-over-time chart.
     *
     * @response AnonymousResourceCollection<PriceHistoryPointResource>
     */
    public function priceHistory(string $slug): AnonymousResourceCollection
    {
        $daily = Cache::remember("product.price-history.{$slug}", 600, function () use ($slug) {
            $product = Product::where('slug', $slug)->active()->firstOrFail();

            return PriceHistory::query()
                ->whereHas('productPrice', fn ($q) => $q->where('product_id', $product->id))
                ->orderBy('recorded_at')
                ->get(['price', 'recorded_at'])
                ->groupBy(fn (PriceHistory $history) => $history->recorded_at->toDateString())
                ->map(fn ($group) => (object) [
                    'date' => $group->first()->recorded_at->toDateString(),
                    'price' => (float) $group->min('price'),
                ])
                ->values();
        });

        return PriceHistoryPointResource::collection($daily);
    }
}
