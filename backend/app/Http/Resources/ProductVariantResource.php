<?php

namespace App\Http\Resources;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A sibling SKU of the product being viewed (same model, different
 * storage/color/size — see ProductController::loadVariants), paired with
 * its own cheapest store price so it can render as a store-price row
 * exactly like ProductPriceComparison's own rows, not just a bare product
 * card.
 *
 * @mixin Product
 */
class ProductVariantResource extends JsonResource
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
        // Same "prefer in-stock, fall back to last known price" rule as
        // ProductResource — a variant that's temporarily out of stock
        // everywhere should still show its last price rather than vanish.
        $pricesForDisplay = $availablePrices->isNotEmpty() ? $availablePrices : $allPrices;
        $cheapestPrice = $pricesForDisplay->sortBy('price')->first();

        return [
            'id' => $this->id,
            'name' => $this->display_name,
            'slug' => $this->slug,
            'image' => $this->thumbnail_url,
            'price' => new ProductPriceResource($cheapestPrice),
        ];
    }
}
