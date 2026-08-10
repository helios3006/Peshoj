<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Records a product's previous slug after it's been regenerated (see
 * RegenerateProductSlugs), so old URLs still resolve — via a permanent
 * redirect to the current slug — instead of 404ing.
 *
 * @property int $id
 * @property string $old_slug
 * @property int $product_id
 */
class ProductSlugRedirect extends Model
{
    protected $fillable = ['old_slug', 'product_id'];

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
