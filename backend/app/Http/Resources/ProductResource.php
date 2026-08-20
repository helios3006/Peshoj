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
        $availablePrices = $allPrices->where('is_available', true);
        // Prefer prices from stores that actually have it in stock; only
        // fall back to unavailable rows if the product is out of stock
        // everywhere, so the page still shows its last known price.
        $pricesForDisplay = $availablePrices->isNotEmpty() ? $availablePrices : $allPrices;
        $lowestPriceEntry = $pricesForDisplay->sortBy('price')->first();
        $lowestPrice = (float) $pricesForDisplay->min('price');
        $highestPrice =  (float) $pricesForDisplay->max('price');
        $storeCount = (float) $availablePrices->unique('store_id')->count();

        return [
            'id' => $this->id,
            'name' => $this->display_name,
            'slug' => $this->slug,
            'brand' => $this->brand,
            'category' => [
                'name' => $this->category->display_name,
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
