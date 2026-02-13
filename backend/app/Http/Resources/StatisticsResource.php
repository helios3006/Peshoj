<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property int $products_count
 * @property int $stores_count
 * @property int $prices_compared
 * @property int $users_count
 */
class StatisticsResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, int>
     */
    public function toArray(Request $request): array
    {
        return [
            'products_count' => $this->products_count,
            'stores_count' => $this->stores_count,
            'prices_compared' => $this->prices_compared,
            'users_count' => $this->users_count,
        ];
    }
}
