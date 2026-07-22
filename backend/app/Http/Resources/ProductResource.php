<?php

namespace App\Http\Resources;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Product
 */
class ProductResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $allPrices = $this->prices;
        $lowestPriceEntry = $allPrices->sortBy('price')->first();
        $lowestPrice = (float) $allPrices->min('price');
        $highestPrice =  (float) $allPrices->max('price');
        $storeCount = (float) $allPrices->unique('store_id')->count();

        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'brand' => $this->brand,
            'category' => [
                'name' => $this->category->name,
                'slug' => $this->category->slug,
            ],
            'image' => $this->thumbnail_url,
            'lowest_price' => $lowestPrice,
            'highest_price' => $highestPrice,
            'discount_percentage' => $lowestPriceEntry?->discount_percentage,
            'store_count' => $storeCount,
            'view_count' => $this->view_count,
            'created_at' => $this->created_at,
        ];
    }
}
