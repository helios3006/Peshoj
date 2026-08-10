<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One row per outbound click on a "Shih në {store}" link (see
 * ClickTrackingController::redirect()). The click_token is set as a cookie
 * on the redirect response and read back by ClickTrackingController::
 * conversion() when the store's confirmation-page pixel fires, so a later
 * sale can be attributed back to this specific click.
 *
 * @property int $id
 * @property string $click_token
 * @property int $product_price_id
 * @property int $product_id
 * @property int $store_id
 * @property int|null $user_id
 * @property string|null $ip_address
 * @property string|null $user_agent
 * @property string|null $referrer
 * @property \Illuminate\Support\Carbon|null $converted_at
 * @property numeric|null $conversion_value
 * @property string|null $order_id
 */
class ClickLog extends Model
{
    protected $fillable = [
        'click_token',
        'product_price_id',
        'product_id',
        'store_id',
        'user_id',
        'ip_address',
        'user_agent',
        'referrer',
        'converted_at',
        'conversion_value',
        'order_id',
    ];

    protected $casts = [
        'converted_at' => 'datetime',
        'conversion_value' => 'decimal:2',
    ];

    /**
     * @return BelongsTo<ProductPrice, $this>
     */
    public function productPrice(): BelongsTo
    {
        return $this->belongsTo(ProductPrice::class);
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * @return BelongsTo<Store, $this>
     */
    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
