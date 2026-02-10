<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PriceAlert extends Model
{
    protected $fillable = [
        'user_id',
        'product_variant_id',
        'target_price',
        'notification_sent_at',
        'is_active',
    ];

    protected $casts = [
        'target_price' => 'decimal:2',
        'notification_sent_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    /**
     * Get the user
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the product variant
     */
    public function productVariant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class);
    }

    /**
     * Scope to get active alerts
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true)
                     ->whereNull('notification_sent_at');
    }

    /**
     * Scope to get alerts for user
     */
    public function scopeForUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    /**
     * Mark alert as triggered
     */
    public function markAsTriggered()
    {
        $this->update([
            'notification_sent_at' => now(),
            'is_active' => false,
        ]);
    }
}
