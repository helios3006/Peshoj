<?php

namespace App\Http\Resources;

use App\Models\PriceAlert;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin PriceAlert $resource
 */
class PriceAlertResource extends JsonResource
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
            'product_variant' => [
                'id' => $this->productVariant->id,
                'name' => $this->productVariant->name,
                'product' => [
                    'id' => $this->productVariant->product->id,
                    'name' => $this->productVariant->product->name,
                    'slug' => $this->productVariant->product->slug,
                ],
            ],
            'target_price' => $this->target_price,
            'is_active' => $this->is_active,
            'is_triggered' => $this->is_triggered,
            'triggered_at' => $this->triggered_at,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
