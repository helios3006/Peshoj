<?php

namespace App\Http\Resources;

use App\Models\ProductPrice;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin ProductPrice $resource
 */
class ProductPriceResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'store' => new StoreResource($this->whenLoaded('store')),
            'currency' => new CurrencyResource($this->whenLoaded('currency')),
            'price' => $this->price,
            'original_price' => $this->original_price,
            'is_on_sale' => $this->is_on_sale,
            'discount_percentage' => $this->discount_percentage,
            'stock_status' => $this->stock_status,
            'condition' => $this->condition,
            'product_url' => $this->product_url,
            'is_available' => $this->is_available,
            'last_checked_at' => $this->last_checked_at,
            'is_stale' => $this->is_stale,
        ];
    }
}
