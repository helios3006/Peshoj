<?php

namespace App\Models;

use App\Models\Concerns\HasLocalizedFields;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;
use Laravel\Scout\Searchable;

/**
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property string|null $description
 * @property int $category_id
 * @property string|null $brand
 * @property string|null $model
 * @property string|null $sku
 * @property array<array-key, mixed>|null $specifications
 * @property bool $is_active
 * @property int $view_count
 * @property-read float|null $highest_price
 * @property-read float|null $lowest_price
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\PriceAlert> $priceAlerts
 * @property-read int|null $price_alerts_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\ProductPrice> $prices
 * @property-read int|null $prices_count
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\Category $category
 * @property-read string $thumbnail_url
 * @property-read string $short_description
 * @property-read string $display_name
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\ProductImage> $images
 * @property-read int|null $images_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\ProductPrice> $prices
 * @property-read int|null $prices_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\UserWatchlist> $watchlists
 * @property-read int|null $watchlists_count
 *
 * @method static Builder<static>|Product active()
 * @method static Builder<static>|Product byBrand(string $brand)
 * @method static Builder<static>|Product newModelQuery()
 * @method static Builder<static>|Product newQuery()
 * @method static Builder<static>|Product query()
 * @method static Builder<static>|Product whereBrand($value)
 * @method static Builder<static>|Product whereCategoryId($value)
 * @method static Builder<static>|Product whereCreatedAt($value)
 * @method static Builder<static>|Product whereDescription($value)
 * @method static Builder<static>|Product whereId($value)
 * @method static Builder<static>|Product whereIsActive($value)
 * @method static Builder<static>|Product whereModel($value)
 * @method static Builder<static>|Product whereName($value)
 * @method static Builder<static>|Product whereSku($value)
 * @method static Builder<static>|Product whereSlug($value)
 * @method static Builder<static>|Product whereSpecifications($value)
 * @method static Builder<static>|Product whereUpdatedAt($value)
 * @method static Builder<static>|Product whereViewCount($value)
 *
 * @mixin \Eloquent
 */
class Product extends Model
{
    use HasLocalizedFields;
    use Searchable;

    protected $fillable = [
        'category_id',
        'name',
        'name_en',
        'slug',
        'description',
        'description_en',
        'brand',
        'model',
        'sku',
        'specifications',
        'is_active',
        'view_count',
        'ai_description',
        'ai_description_en',
        'ai_description_generated_at',
        'translated_at',
    ];

    protected $casts = [
        'specifications' => 'array',
        'is_active' => 'boolean',
        'view_count' => 'integer',
        'ai_description' => 'array',
        'ai_description_en' => 'array',
        'ai_description_generated_at' => 'datetime',
        'translated_at' => 'datetime',
    ];

    /**
     * Boot the model and register event listeners
     */
    protected static function booted(): void
    {
        static::saved(function (Product $product) {
            Cache::forget("product.detail.{$product->slug}");
            Cache::forget('products.trending');
            Cache::forget('products.price-drops');
            Cache::forget('products.top-discounts');
        });

        static::deleted(function (Product $product) {
            Cache::forget("product.detail.{$product->slug}");
            Cache::forget('products.trending');
            Cache::forget('products.price-drops');
            Cache::forget('products.top-discounts');
        });
    }

    /**
     * Get the category this product belongs to
     *
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Get product images
     *
     * @return HasMany<ProductImage, $this>
     */
    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class);
    }

    /**
     * Get product prices
     *
     * @return HasMany<ProductPrice, $this>
     */
    public function prices(): HasMany
    {
        return $this->hasMany(ProductPrice::class);
    }

    /**
     * Get price alerts for this product
     *
     * @return HasMany<PriceAlert, $this>
     */
    public function priceAlerts(): HasMany
    {
        return $this->hasMany(PriceAlert::class);
    }

    /**
     * Get user watchlists
     *
     * @return HasMany<UserWatchlist, $this>
     */
    public function watchlists(): HasMany
    {
        return $this->hasMany(UserWatchlist::class);
    }

    /**
     * Get reviews for this product
     *
     * @return HasMany<ProductReview, $this>
     */
    public function reviews(): HasMany
    {
        return $this->hasMany(ProductReview::class);
    }

    /**
     * Scope to only get active products
     *
     * @param  Builder<Product>  $query
     * @return Builder<Product>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope to filter by brand
     *
     * @param  Builder<Product>  $query
     * @return Builder<Product>
     */
    public function scopeByBrand(Builder $query, string $brand): Builder
    {
        return $query->where('brand', $brand);
    }

    /**
     * Increment view count
     */
    public function incrementViews(): void
    {
        $this->increment('view_count');
    }

    /**
     * Get the thumbnail URL
     */
    public function getThumbnailUrlAttribute(): string
    {
        $primaryImage = $this->images->firstWhere('is_primary', true);
        $url = $primaryImage->url ?? 'no image found';

        return $url;
    }

    /**
     * Listing condition/grade markers stores commonly tack onto a title in
     * parentheses ("(USED)", "(ESIM)", "(A+++)") — these describe a specific
     * store's listing, not the product itself, and read poorly as part of a
     * canonical product name once several stores' listings are merged into
     * one page. Condition is already surfaced per-store in the price list
     * (see ProductPrice::$condition / PriceRow in the frontend). Public so
     * RegenerateProductSlugs can pre-filter candidates by the same list.
     */
    public const array NAME_CONDITION_MARKERS = [
        'used', 'new', 'esim', 'e-sim', 'refurbished', 'renewed', 'reconditioned',
        'vitrine', 'a+++', 'a++', 'a+',
    ];

    /**
     * The product name for display. Prefers the AI-generated clean title
     * (see ProductCopywriterService) — just product type + brand + model,
     * with storage/color/RAM/capacity/SKU-code clutter stripped (e.g.
     * "FURRE HOTPOINT HAO 455C B 71 LT" -> "FURRE HOTPOINT HAO") — since a
     * regex can't reliably tell "model" from "spec clutter" across every
     * category the catalog covers. Falls back to the raw name with just
     * trailing parenthetical condition markers stripped (e.g. "SAMSUNG S25
     * ULTRA (USED)" -> "SAMSUNG S25 ULTRA") for products without an AI title
     * yet.
     */
    public function getDisplayNameAttribute(): string
    {
        // In English, prefer the translated AI title, then the translated raw
        // name, before falling back to Albanian — a product translated by
        // products:translate but not yet given an AI description still reads
        // in English, and one with neither degrades to the original name
        // rather than to nothing.
        if ($this->isEnglish()) {
            $englishAiTitle = trim((string) ($this->ai_description_en['title'] ?? ''));
            if ($englishAiTitle !== '') {
                return $englishAiTitle;
            }

            $englishName = trim((string) $this->name_en);
            if ($englishName !== '') {
                return $this->stripConditionMarkers($englishName);
            }
        }

        $aiTitle = trim((string) ($this->ai_description['title'] ?? ''));
        if ($aiTitle !== '') {
            return $aiTitle;
        }

        return $this->stripConditionMarkers($this->name);
    }

    /**
     * The full AI description block in the request's locale. Falls back to
     * the Albanian block rather than to null, so an English reader still
     * gets the rich product copy on a product whose description hasn't been
     * through products:translate --descriptions yet.
     *
     * @return array<string, mixed>|null
     */
    public function getDisplayAiDescriptionAttribute(): ?array
    {
        if ($this->isEnglish() && filled($this->ai_description_en)) {
            return $this->ai_description_en;
        }

        return $this->ai_description;
    }

    /**
     * The raw scraped description in the request's locale, falling back to
     * the original when untranslated.
     */
    public function getDisplayDescriptionAttribute(): ?string
    {
        return $this->localized('description');
    }

    /**
     * Strip trailing parenthetical condition markers, e.g.
     * "SAMSUNG S25 ULTRA (USED)" -> "SAMSUNG S25 ULTRA".
     */
    private function stripConditionMarkers(string $name): string
    {
        $markers = implode('|', array_map(
            fn (string $marker) => preg_quote($marker, '/'),
            self::NAME_CONDITION_MARKERS
        ));
        $pattern = '/[\(\[]\s*('.$markers.')\s*[\)\]]/i';
        $cleaned = preg_replace($pattern, '', $name) ?? $name;
        $cleaned = trim(preg_replace('/\s+/', ' ', $cleaned) ?? $cleaned);

        return $cleaned !== '' ? $cleaned : $name;
    }

    /**
     * A short blurb for the product. Prefers the AI-generated intro (see
     * ProductCopywriterService) — a general, model-level sentence in the
     * style of "The Apple iPhone 17 Pro Max, 256GB Silver features a
     * 6.7-inch display..." — since scraped descriptions are usually either
     * missing or store-specific listing text, not this kind of copy. Falls
     * back to the scraped description when it's substantial enough, then to
     * a summary built from brand/model/category/specifications so every
     * product has something to show.
     */
    public function getShortDescriptionAttribute(): string
    {
        // Same "prefer translated, fall back to Albanian" chain as
        // display_ai_description/display_description, rather than giving up
        // on an untranslated product straight to the terse generated
        // fallback — most of the catalog won't have English AI copy yet.
        if ($this->isEnglish()) {
            $englishIntro = trim((string) ($this->ai_description_en['intro'] ?? ''));
            if ($englishIntro !== '') {
                return $englishIntro;
            }
        }

        $aiIntro = trim((string) ($this->ai_description['intro'] ?? ''));
        if ($aiIntro !== '') {
            return $aiIntro;
        }

        if ($this->isEnglish()) {
            $englishDescription = trim(strip_tags((string) $this->description_en));
            if (mb_strlen($englishDescription) >= 30) {
                return $this->truncateDescription($englishDescription, 180);
            }
        }

        $description = trim(strip_tags((string) $this->description));

        if (mb_strlen($description) >= 30) {
            return $this->truncateDescription($description, 180);
        }

        return $this->buildFallbackDescription($description);
    }

    private function truncateDescription(string $text, int $maxLength): string
    {
        if (mb_strlen($text) <= $maxLength) {
            return $text;
        }

        $truncated = mb_substr($text, 0, $maxLength);
        $lastSpace = mb_strrpos($truncated, ' ');
        if ($lastSpace !== false) {
            $truncated = mb_substr($truncated, 0, $lastSpace);
        }

        return rtrim($truncated, ' ,.').'…';
    }

    private function buildFallbackDescription(string $existing): string
    {
        $english = $this->isEnglish();
        $categoryName = $english
            ? ($this->category->display_name ?? null)
            : ($this->category->name ?? null);

        $intro = array_filter([
            $this->brand && $this->model ? "{$this->brand} {$this->model}" : $this->brand ?? $this->model,
            $categoryName
                ? ($english ? "from the {$categoryName} category" : "nga kategoria {$categoryName}")
                : null,
        ]);

        $summary = trim(implode(' ', $intro));
        $summary = $summary === '' ? '' : "{$summary}.";

        $specs = $this->formatTopSpecifications();
        if ($specs !== '') {
            $summary = trim("{$summary} {$specs}");
        }

        if ($existing !== '') {
            $summary = trim($existing.($summary !== '' ? " — {$summary}" : ''));
        }

        if ($summary !== '') {
            return $summary;
        }

        $name = $english ? ($this->name_en ?: $this->name) : $this->name;

        return $english
            ? "Find more details about {$name} in the specifications below."
            : "Zbulo më shumë detaje për {$name} te specifikimet më poshtë.";
    }

    private function formatTopSpecifications(): string
    {
        if (! is_array($this->specifications) || $this->specifications === []) {
            return '';
        }

        $entries = [];
        foreach ($this->specifications as $key => $value) {
            if ($value === null || $value === '' || is_array($value)) {
                continue;
            }

            $label = ucfirst(str_replace('_', ' ', (string) $key));
            $entries[] = "{$label}: {$value}";

            if (count($entries) >= 3) {
                break;
            }
        }

        return implode(', ', $entries);
    }

    /**
     * Get the lowest price for this product
     */
    public function getLowestPriceAttribute(): ?float
    {
        return $this->prices()->min('price');
    }

    /**
     * Get the highest price for this product
     */
    public function getHighestPriceAttribute(): ?float
    {
        return $this->prices()->max('price');
    }

    /**
     * Get the indexable data array for the model.
     *
     * @return array<string, mixed>
     */
    public function toSearchableArray(): array
    {
        $array = [
            'id' => (int) $this->id,
            'name' => $this->name,
            // Both languages are indexed on every document rather than kept
            // in two indexes: a shopper searching "toothbrush holder" and one
            // searching "mbajtëse furçe dhëmbësh" should reach the same
            // product, whichever language the interface is currently in.
            'name_en' => $this->name_en,
            'description' => $this->description,
            'description_en' => $this->description_en,
            'model' => $this->model,
            'sku' => $this->sku,
            'category_id' => (int) $this->category_id,
            'brand' => $this->brand,
            // Use a very high number for products without prices so they sort to the end
            'lowest_price' => $this->lowest_price !== null ? (float) $this->lowest_price : 9999999.99,
            'is_active' => (bool) $this->is_active,
            'view_count' => (int) $this->view_count,
            'created_at' => $this->created_at->timestamp,
        ];

        // Flatten all specs: "ram" => "16GB" becomes its own field in the index
        if ($this->specifications) {
            foreach ($this->specifications as $key => $value) {
                $array[$key] = $value;
            }
        }

        return $array;
    }

    /**
     * Get the Scout index name for the model.
     */
    public function searchableAs(): string
    {
        return 'products';
    }
}
