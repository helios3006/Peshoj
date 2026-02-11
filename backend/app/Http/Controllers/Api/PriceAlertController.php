<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PriceAlertResource;
use App\Models\PriceAlert;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\JsonResponse;

class PriceAlertController extends Controller
{
    /**
     * Get user's price alerts
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $alerts = PriceAlert::with(['productVariant.product', 'productVariant.prices.store'])
            ->forUser($request->user()->id)
            ->latest()
            ->get();

        return PriceAlertResource::collection($alerts);
    }

    /**
     * Create price alert
     */
    public function store(Request $request): PriceAlertResource|JsonResponse
    {
        $request->validate([
            'product_variant_id' => 'required|exists:product_variants,id',
            'target_price' => 'required|numeric|min:0',
        ]);

        // Check if alert already exists for this variant
        $exists = PriceAlert::forUser($request->user()->id)
            ->where('product_variant_id', $request->product_variant_id)
            ->active()
            ->exists();

        if ($exists) {
            return response()->json([
                'message' => 'Price alert already exists for this product variant',
            ], 422);
        }

        $alert = PriceAlert::create([
            'user_id' => $request->user()->id,
            'product_variant_id' => $request->product_variant_id,
            'target_price' => $request->target_price,
            'is_active' => true,
        ]);

        return (new PriceAlertResource($alert))
            ->response()
            ->setStatusCode(201);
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
}
