<?php

namespace App\Models;

use App\Enums\PriceAlertType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $user_id
 * @property int $product_id
 * @property numeric $target_price
 * @property string $condition
 * @property \App\Enums\PriceAlertType $alert_type
 * @property numeric|null $min_price_reduction
 * @property numeric|null $starting_price
 * @property bool $is_active
 * @property int $is_triggered
 * @property string|null $triggered_at
 * @property string|null $notified_at
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\Product|null $product
 * @property-read \App\Models\User $user
 *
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
 * @method static Builder<static>|PriceAlert whereTargetPrice($value)
 * @method static Builder<static>|PriceAlert whereTriggeredAt($value)
 * @method static Builder<static>|PriceAlert whereUpdatedAt($value)
 * @method static Builder<static>|PriceAlert whereUserId($value)
 *
 * @mixin \Eloquent
 */
class PriceAlert extends Model
{
    protected $fillable = [
        'user_id',
        'product_id',
        'target_price',
        'condition',
        'alert_type',
        'min_price_reduction',
        'starting_price',
        'is_active',
        'is_triggered',
        'triggered_at',
        'notified_at',
    ];

    protected $casts = [
        'target_price' => 'decimal:2',
        'min_price_reduction' => 'decimal:2',
        'starting_price' => 'decimal:2',
        'alert_type' => PriceAlertType::class,
        'is_active' => 'boolean',
        'is_triggered' => 'boolean',
        'triggered_at' => 'datetime',
        'notified_at' => 'datetime',
    ];

    /**
     * Get the user
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the product
     *
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Scope to get active alerts
     *
     * @param  Builder<PriceAlert>  $query
     * @return Builder<PriceAlert>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->where('is_triggered', false);
    }

    /**
     * Scope to get alerts for user
     *
     * @param  Builder<PriceAlert>  $query
     * @return Builder<PriceAlert>
     */
    public function scopeForUser(Builder $query, int $userId): Builder
    {
        return $query->where('user_id', $userId);
    }

    /**
     * Mark a one-time (target_price) alert as triggered — deactivates it.
     */
    public function markAsTriggered(): void
    {
        $this->update([
            'is_triggered' => true,
            'triggered_at' => now(),
            'is_active' => false,
        ]);
    }

    /**
     * Record a firing of a repeating (price_drop) alert: stays active, and
     * target_price becomes the new threshold for the *next* notification
     * (the just-notified price minus the configured minimum reduction).
     */
    public function recordDropNotification(float $lowestPrice): void
    {
        $this->update([
            'triggered_at' => now(),
            'target_price' => $lowestPrice - (float) $this->min_price_reduction,
        ]);
    }
}
