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
            'product' => new ProductDetailResource($this->whenLoaded('product')),
            'target_price' => $this->target_price,
            'is_active' => $this->is_active,
            'is_triggered' => $this->is_triggered,
            'triggered_at' => $this->triggered_at,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
