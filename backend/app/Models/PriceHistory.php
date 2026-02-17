<?php

namespace App\Models;

use App\Enums\StockStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $product_price_id
 * @property numeric $price
 * @property numeric|null $original_price
 * @property string $stock_status
 * @property \Illuminate\Support\Carbon $recorded_at
 * @property-read \App\Models\ProductPrice $productPrice
 *
 * @method static Builder<static>|PriceHistory dateRange(string $startDate, string $endDate)
 * @method static Builder<static>|PriceHistory newModelQuery()
 * @method static Builder<static>|PriceHistory newQuery()
 * @method static Builder<static>|PriceHistory query()
 * @method static Builder<static>|PriceHistory recent()
 * @method static Builder<static>|PriceHistory whereId($value)
 * @method static Builder<static>|PriceHistory whereOriginalPrice($value)
 * @method static Builder<static>|PriceHistory wherePrice($value)
 * @method static Builder<static>|PriceHistory whereProductPriceId($value)
 * @method static Builder<static>|PriceHistory whereRecordedAt($value)
 * @method static Builder<static>|PriceHistory whereStockStatus($value)
 *
 * @mixin \Eloquent
 */
class PriceHistory extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'product_price_id',
        'price',
        'original_price',
        'stock_status',
        'recorded_at',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'original_price' => 'decimal:2',
        'recorded_at' => 'datetime',
        'stock_status' => StockStatus::class,
    ];

    /**
     * Get the product price
     *
     * @return BelongsTo<ProductPrice, $this>
     */
    public function productPrice(): BelongsTo
    {
        return $this->belongsTo(ProductPrice::class);
    }

    /**
     * Scope to order by most recent
     *
     * @param  Builder<PriceHistory>  $query
     * @return Builder<PriceHistory>
     */
    public function scopeRecent(Builder $query): Builder
    {
        return $query->orderBy('recorded_at', 'desc');
    }

    /**
     * Scope to filter by date range
     *
     * @param  Builder<PriceHistory>  $query
     * @return Builder<PriceHistory>
     */
    public function scopeDateRange(Builder $query, string $startDate, string $endDate): Builder
    {
        return $query->whereBetween('recorded_at', [$startDate, $endDate]);
    }
}
