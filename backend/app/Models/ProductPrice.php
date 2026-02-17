<?php

namespace App\Models;

use App\Enums\ProductCondition;
use App\Enums\StockStatus;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;

/**
 * @property int $id
 * @property int $product_variant_id
 * @property int $store_id
 * @property int $currency_id
 * @property numeric $price
 * @property numeric|null $original_price
 * @property string $product_url
 * @property string $stock_status
 * @property string $condition
 * @property bool $is_available
 * @property \Illuminate\Support\Carbon|null $last_checked_at
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\Currency $currency
 * @property-read float|null $discount_percentage
 * @property-read bool $is_on_sale
 * @property-read bool $is_stale
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\PriceHistory> $histories
 * @property-read int|null $histories_count
 * @property-read \App\Models\ProductVariant $productVariant
 * @property-read \App\Models\Store $store
 *
 * @method static Builder<static>|ProductPrice available()
 * @method static Builder<static>|ProductPrice inStock()
 * @method static Builder<static>|ProductPrice newModelQuery()
 * @method static Builder<static>|ProductPrice newQuery()
 * @method static Builder<static>|ProductPrice query()
 * @method static Builder<static>|ProductPrice whereCondition($value)
 * @method static Builder<static>|ProductPrice whereCreatedAt($value)
 * @method static Builder<static>|ProductPrice whereCurrencyId($value)
 * @method static Builder<static>|ProductPrice whereId($value)
 * @method static Builder<static>|ProductPrice whereIsAvailable($value)
 * @method static Builder<static>|ProductPrice whereLastCheckedAt($value)
 * @method static Builder<static>|ProductPrice whereOriginalPrice($value)
 * @method static Builder<static>|ProductPrice wherePrice($value)
 * @method static Builder<static>|ProductPrice whereProductUrl($value)
 * @method static Builder<static>|ProductPrice whereProductVariantId($value)
 * @method static Builder<static>|ProductPrice whereStockStatus($value)
 * @method static Builder<static>|ProductPrice whereStoreId($value)
 * @method static Builder<static>|ProductPrice whereUpdatedAt($value)
 *
 * @mixin \Eloquent
 */
class ProductPrice extends Model
{
    protected $fillable = [
        'product_variant_id',
        'store_id',
        'currency_id',
        'price',
        'original_price',
        'product_url',
        'stock_status',
        'condition',
        'is_available',
        'last_checked_at',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'original_price' => 'decimal:2',
        'is_available' => 'boolean',
        'last_checked_at' => 'datetime',
        'stock_status' => StockStatus::class,
        'condition' => ProductCondition::class,
    ];

    /**
     * Boot the model and register event listeners
     */
    protected static function booted(): void
    {
        static::saved(function (ProductPrice $price) {
            $variant = $price->productVariant;
            $product = $variant->product;
            Cache::forget("product.detail.{$product->slug}");
            Cache::forget('products.trending');
            Cache::forget('products.price-drops');

        });

        static::deleted(function (ProductPrice $price) {
            $variant = $price->productVariant;
            $product = $variant->product;
            Cache::forget("product.detail.{$product->slug}");
            Cache::forget('products.trending');
            Cache::forget('products.price-drops');
        });
    }

    /**
     * Get the product variant
     *
     * @return BelongsTo<ProductVariant, $this>
     */
    public function productVariant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class);
    }

    /**
     * Get the store
     *
     * @return BelongsTo<Store, $this>
     */
    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    /**
     * Get the currency
     *
     * @return BelongsTo<Currency, $this>
     */
    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class);
    }

    /**
     * Get price history
     *
     * @return HasMany<PriceHistory, $this>
     */
    public function histories(): HasMany
    {
        return $this->hasMany(PriceHistory::class);
    }

    /**
     * Scope for available products
     *
     * @param  Builder<ProductPrice>  $query
     * @return Builder<ProductPrice>
     */
    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where('is_available', true);
    }

    /**
     * Scope for in stock products
     *
     * @param  Builder<ProductPrice>  $query
     * @return Builder<ProductPrice>
     */
    public function scopeInStock(Builder $query): Builder
    {
        return $query->where('stock_status', StockStatus::IN_STOCK);
    }

    /**
     * Check if price is on sale
     */
    public function getIsOnSaleAttribute(): bool
    {
        // FIX: Explicitly check is_null for the string/decimal field
        return ! is_null($this->original_price) && $this->original_price > $this->price;
    }

    /**
     * Get discount percentage
     */
    public function getDiscountPercentageAttribute(): ?float
    {
        if (! $this->is_on_sale) {
            return null;
        }
        // avoid division by zero just in case
        if ($this->original_price <= 0) {
            return null;
        }

        return round((($this->original_price - $this->price) / $this->original_price) * 100, 2);
    }

    /**
     * Check if data is stale (older than 24 hours)
     */
    public function getIsStaleAttribute(): bool
    {
        // FIX: Strict boolean check. Larastan doesn't like !$this->last_checked_at
        // if the value is a Carbon object or null.
        if (is_null($this->last_checked_at)) {
            return true;
        }

        return $this->last_checked_at->lt(Carbon::now()->subHours(24));
    }
}
