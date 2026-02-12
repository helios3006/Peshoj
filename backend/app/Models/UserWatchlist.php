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
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\Product $product
 * @property-read \App\Models\User $user
 * @method static Builder<static>|UserWatchlist forUser(int $userId)
 * @method static Builder<static>|UserWatchlist newModelQuery()
 * @method static Builder<static>|UserWatchlist newQuery()
 * @method static Builder<static>|UserWatchlist query()
 * @method static Builder<static>|UserWatchlist whereCreatedAt($value)
 * @method static Builder<static>|UserWatchlist whereId($value)
 * @method static Builder<static>|UserWatchlist whereProductId($value)
 * @method static Builder<static>|UserWatchlist whereProductVariantId($value)
 * @method static Builder<static>|UserWatchlist whereUpdatedAt($value)
 * @method static Builder<static>|UserWatchlist whereUserId($value)
 * @mixin \Eloquent
 */
class UserWatchlist extends Model
{
    protected $fillable = [
        'user_id',
        'product_id',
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
     * Get the product
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Scope to get watchlist for specific user
     * @param Builder<UserWatchlist> $query
     * @param int $userId
     * @return Builder<UserWatchlist>
     */
    public function scopeForUser(Builder $query, int $userId): Builder
    {
        return $query->where('user_id', $userId);
    }
}
