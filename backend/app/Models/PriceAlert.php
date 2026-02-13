<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $user_id
 * @property int $product_id
 * @property int|null $product_variant_id
 * @property numeric $target_price
 * @property string $condition
 * @property bool $is_active
 * @property int $is_triggered
 * @property string|null $triggered_at
 * @property string|null $notified_at
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\ProductVariant|null $productVariant
 * @property-read \App\Models\User $user
 * @method static Builder<static>|PriceAlert active()
 * @method static Builder<static>|PriceAlert forUser(int $userId)
 * @method static Builder<static>|PriceAlert newModelQuery()
 * @method static Builder<static>|PriceAlert newQuery()
 * @method static Builder<static>|PriceAlert query()
 * @method static Builder<static>|PriceAlert whereCondition($value)
 * @method static Builder<static>|PriceAlert whereCreatedAt($value)
 * @method static Builder<static>|PriceAlert whereId($value)
 * @method static Builder<static>|PriceAlert whereIsActive($value)
 * @method static Builder<static>|PriceAlert whereIsTriggered($value)
 * @method static Builder<static>|PriceAlert whereNotifiedAt($value)
 * @method static Builder<static>|PriceAlert whereProductId($value)
 * @method static Builder<static>|PriceAlert whereProductVariantId($value)
 * @method static Builder<static>|PriceAlert whereTargetPrice($value)
 * @method static Builder<static>|PriceAlert whereTriggeredAt($value)
 * @method static Builder<static>|PriceAlert whereUpdatedAt($value)
 * @method static Builder<static>|PriceAlert whereUserId($value)
 * @mixin \Eloquent
 */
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
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the product variant
     * @return BelongsTo<ProductVariant, $this>
     */
    public function productVariant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class);
    }

    /**
     * Scope to get active alerts
     * @param Builder<PriceAlert> $query
     * @return Builder<PriceAlert>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)
                     ->whereNull('notification_sent_at');
    }

    /**
     * Scope to get alerts for user
     * @param Builder<PriceAlert> $query
     * @param int $userId
     * @return Builder<PriceAlert>
     */
    public function scopeForUser(Builder $query, int $userId): Builder
    {
        return $query->where('user_id', $userId);
    }

    /**
     * Mark alert as triggered
     * @return void
     */
    public function markAsTriggered(): void
    {
        $this->update([
            'notification_sent_at' => now(),
            'is_active' => false,
        ]);
    }
}
