<?php

namespace App\Http\Controllers\Api;

use App\Enums\PriceAlertType;
use App\Http\Controllers\Controller;
use App\Http\Requests\PriceAlertStoreRequest;
use App\Http\Requests\PriceAlertUpdateRequest;
use App\Http\Resources\PriceAlertResource;
use App\Models\PriceAlert;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PriceAlertController extends Controller
{
    /**
     * Get user's price alerts
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $alerts = PriceAlert::with(['product', 'product.prices.store'])
            ->forUser($request->user()->id)
            ->latest()
            ->get();

        return PriceAlertResource::collection($alerts);
    }

    /**
     * Create price alert
     */
    public function store(PriceAlertStoreRequest $request): PriceAlertResource|JsonResponse
    {
        $data = $request->validated();

        // Check if alert already exists for this product
        $exists = PriceAlert::forUser($request->user()->id)
            ->where('product_id', $data['product_id'])
            ->active()
            ->exists();

        if ($exists) {
            return response()->json([
                'message' => 'Price alert already exists for this product',
            ], 422);
        }

        $product = Product::findOrFail($data['product_id']);
        $currentPrice = $this->lowestAvailablePrice($product);
        $alertType = PriceAlertType::from($data['alert_type']);

        $alert = PriceAlert::create([
            'user_id' => $request->user()->id,
            'product_id' => $product->id,
            'alert_type' => $alertType,
            'condition' => $data['condition'] ?? 'below_or_equal',
            'starting_price' => $currentPrice,
            'target_price' => $this->resolveTargetPrice($alertType, $data, $currentPrice),
            'min_price_reduction' => $data['min_price_reduction'] ?? null,
            'is_active' => true,
        ]);

        return (new PriceAlertResource($alert))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Update an existing price alert (target price / drop threshold, mode, condition).
     * Reactivates the alert if it had already fired.
     */
    public function update(PriceAlertUpdateRequest $request, int $id): PriceAlertResource
    {
        $alert = PriceAlert::forUser($request->user()->id)
            ->where('id', $id)
            ->firstOrFail();

        $data = $request->validated();
        $alertType = PriceAlertType::from($data['alert_type']);
        $currentPrice = $this->lowestAvailablePrice($alert->product);

        $alert->update([
            'alert_type' => $alertType,
            'condition' => $data['condition'] ?? $alert->condition,
            'target_price' => $this->resolveTargetPrice($alertType, $data, $currentPrice),
            'min_price_reduction' => $data['min_price_reduction'] ?? null,
            'is_active' => true,
            'is_triggered' => false,
        ]);

        return new PriceAlertResource($alert);
    }

    /**
     * Delete price alert
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $alert = PriceAlert::forUser($request->user()->id)
            ->where('id', $id)
            ->firstOrFail();

        $alert->delete();

        return response()->json([
            'message' => 'Price alert deleted',
        ]);
    }

    private function lowestAvailablePrice(Product $product): ?float
    {
        $price = $product->prices()->where('is_available', true)->min('price');

        return $price !== null ? (float) $price : null;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function resolveTargetPrice(PriceAlertType $alertType, array $data, ?float $currentPrice): float
    {
        if ($alertType === PriceAlertType::TARGET_PRICE) {
            return (float) $data['target_price'];
        }

        // price_drop mode: target_price doubles as "the next threshold that
        // triggers a notification" — starts at current price minus the
        // configured minimum reduction, then gets recomputed on every fire
        // (see PriceAlert::recordDropNotification).
        return ($currentPrice ?? 0) - (float) $data['min_price_reduction'];
    }
}
