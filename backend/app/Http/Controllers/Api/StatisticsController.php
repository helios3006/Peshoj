<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\StatisticsResource;
use App\Models\Product;
use App\Models\Store;
use App\Models\ProductPrice;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

class StatisticsController extends Controller
{
    /**
     * Get platform statistics
     */
    public function index(): StatisticsResource
    {
        // Cache statistics for 1 hour
        $stats = Cache::remember('platform_statistics', 3600, function () {
            return [
                'products_count' => Product::active()->count(),
                'stores_count' => Store::active()->count(),
                'prices_compared' => ProductPrice::count(),
                'users_count' => User::count(),
            ];
        });

        return new StatisticsResource((object) $stats);
    }
}
