<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $product_id
 * @property int|null $product_variant_id
 * @property string $url
 * @property string|null $alt_text
 * @property int $sort_order
 * @property bool $is_primary
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\Product $product
 * @method static Builder<static>|ProductImage newModelQuery()
 * @method static Builder<static>|ProductImage newQuery()
 * @method static Builder<static>|ProductImage ordered()
 * @method static Builder<static>|ProductImage primary()
 * @method static Builder<static>|ProductImage query()
 * @method static Builder<static>|ProductImage whereAltText($value)
 * @method static Builder<static>|ProductImage whereCreatedAt($value)
 * @method static Builder<static>|ProductImage whereId($value)
 * @method static Builder<static>|ProductImage whereIsPrimary($value)
 * @method static Builder<static>|ProductImage whereProductId($value)
 * @method static Builder<static>|ProductImage whereProductVariantId($value)
 * @method static Builder<static>|ProductImage whereSortOrder($value)
 * @method static Builder<static>|ProductImage whereUpdatedAt($value)
 * @method static Builder<static>|ProductImage whereUrl($value)
 * @mixin \Eloquent
 */
class ProductImage extends Model
{
    protected $fillable = [
        'product_id',
        'url',
        'alt_text',
        'sort_order',
        'is_primary',   
    ];

    protected $casts = [
        'sort_order' => 'integer',
        'is_primary' => 'boolean',
    ];

    /**
     * Get the product
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Scope to get primary image
     * @param Builder<ProductImage> $query
     * @return Builder<ProductImage>
     */
    public function scopePrimary(Builder $query): Builder
    {
        return $query->where('is_primary', true);
    }

    /**
     * Scope to order by sort order
     * @param Builder<ProductImage> $query
     * @return Builder<ProductImage>
     * 
     */
    public function scopeOrdered($query): Builder
    {
        return $query->orderBy('sort_order');
    }
}
