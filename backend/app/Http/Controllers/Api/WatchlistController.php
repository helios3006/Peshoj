<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\WatchlistResource;
use App\Models\UserWatchlist;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\JsonResponse;

class WatchlistController extends Controller
{
    /**
     * Get user's watchlist
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $watchlist = UserWatchlist::with(['product.category', 'product.variants.prices.store', 'product.images'])
            ->forUser($request->user()->id)
            ->latest()
            ->get();

        return WatchlistResource::collection($watchlist);
    }

    /**
     * Add product to watchlist
     */
    public function store(Request $request): WatchlistResource|JsonResponse
    {
        $request->validate([
            'product_id' => 'required|exists:products,id',
            'notes' => 'nullable|string|max:500',
        ]);

        // Check if already in watchlist
        $exists = UserWatchlist::forUser($request->user()->id)
            ->where('product_id', $request->product_id)
            ->exists();

        if ($exists) {
            return response()->json([
                'message' => 'Product already in watchlist',
            ], 422);
        }

        $watchlist = UserWatchlist::create([
            'user_id' => $request->user()->id,
            'product_id' => $request->product_id,
            'notes' => $request->notes,
        ]);

        return (new WatchlistResource($watchlist))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Remove from watchlist
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $watchlist = UserWatchlist::forUser($request->user()->id)
            ->where('id', $id)
            ->firstOrFail();

        $watchlist->delete();

        return response()->json([
            'message' => 'Product removed from watchlist',
        ]);
    }
}
