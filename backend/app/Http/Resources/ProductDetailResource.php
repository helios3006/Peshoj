<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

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
            'name' => $this->name,
            'slug' => $this->slug,
            'description' => $this->description,
            'brand' => $this->brand,
            'model' => $this->model,
            'sku' => $this->sku,
            'specifications' => $this->specifications,
            'category' => [
                'id' => $this->category->id,
                'name' => $this->category->name,
                'slug' => $this->category->slug,
            ],
            'images' => $this->images->map(fn($image) => [
                'id' => $image->id,
                'url' => $image->image_url ?: 'no image found',
                'alt' => $image->alt_text,
                'is_primary' => $image->is_primary,
            ]),
            'variants' => $this->variants->map(fn($variant) => [
                'id' => $variant->id,
                'name' => $variant->name,
                'sku' => $variant->sku,
                'attributes' => $variant->attributes,
                'prices' => $variant->prices->map(fn($price) => [
                    'id' => $price->id,
                    'store' => [
                        'id' => $price->store->id,
                        'name' => $price->store->name,
                        'logo' => $price->store->logo_url,
                    ],
                    'price' => $price->price,
                    'original_price' => $price->original_price,
                    'is_on_sale' => $price->is_on_sale,
                    'discount_percentage' => $price->discount_percentage,
                    'currency' => $price->currency->code,
                    'currency_symbol' => $price->currency->symbol,
                    'stock_status' => $price->stock_status,
                    'condition' => $price->condition,
                    'url' => $price->product_url,
                    'last_checked_at' => $price->last_checked_at,
                    'is_stale' => $price->is_stale,
                    'price_history' => $price->histories->map(fn($history) => [
                        'price' => $history->price,
                        'recorded_at' => $history->recorded_at,
                    ]),
                ]),
            ]),
            'view_count' => $this->view_count,
        ];
    }
}
