<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\Product
 */
class ProductDetailResource extends JsonResource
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
            'name' => $this->display_name,
            'slug' => $this->slug,
            'description' => $this->display_description,
            'short_description' => $this->short_description,
            'brand' => $this->brand,
            'model' => $this->model,
            'sku' => $this->sku,
            'specifications' => $this->specifications,
            'ai_description' => $this->display_ai_description,
            'category' => new CategoryResource($this->whenLoaded('category')),
            'images' => ProductImageResource::collection($this->whenLoaded('images')),
            'prices' => ProductPriceResource::collection($this->whenLoaded('prices')),
            'variants' => ProductVariantResource::collection($this->whenLoaded('variants')),
            'view_count' => $this->view_count,
        ];
    }
}
