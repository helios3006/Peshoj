<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Carbon\Carbon;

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
    ];

    /**
     * Get the product variant
     */
    public function productVariant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class);
    }

    /**
     * Get the store
     */
    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    /**
     * Get the currency
     */
    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class);
    }

    /**
     * Get price history
     */
    public function histories(): HasMany
    {
        return $this->hasMany(PriceHistory::class);
    }

    /**
     * Scope for available products
     */
    public function scopeAvailable($query)
    {
        return $query->where('is_available', true);
    }

    /**
     * Scope for in stock products
     */
    public function scopeInStock($query)
    {
        return $query->where('stock_status', 'in_stock');
    }

    /**
     * Check if price is on sale
     */
    public function getIsOnSaleAttribute(): bool
    {
        return $this->original_price && $this->original_price > $this->price;
    }

    /**
     * Get discount percentage
     */
    public function getDiscountPercentageAttribute(): ?float
    {
        if (!$this->is_on_sale) {
            return null;
        }
        return round((($this->original_price - $this->price) / $this->original_price) * 100, 2);
    }

    /**
     * Check if data is stale (older than 24 hours)
     */
    public function getIsStaleAttribute(): bool
    {
        if (!$this->last_checked_at) {
            return true;
        }
        return $this->last_checked_at->lt(Carbon::now()->subHours(24));
    }
}
