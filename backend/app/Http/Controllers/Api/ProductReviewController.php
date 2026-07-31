<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductReviewResource;
use App\Models\Product;
use App\Models\ProductReview;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductReviewController extends Controller
{
    /**
     * Get reviews for a product, with a rating summary and the current
     * user's own review (if any).
     *
     * @return array{
     *   data: array<int, array{id: int, rating: int, comment: string|null, pros: string|null, cons: string|null, user_name: string, is_mine: bool, created_at: string, updated_at: string}>,
     *   summary: array{average: float, count: int, breakdown: array<int, array{rating: int, count: int, percentage: float}>},
     *   my_review: array{id: int, rating: int, comment: string|null, pros: string|null, cons: string|null, user_name: string, is_mine: bool, created_at: string, updated_at: string}|null,
     *   current_page: int,
     *   last_page: int,
     *   per_page: int,
     *   total: int
     * }
     */
    public function index(Request $request, string $slug)
    {
        $product = Product::where('slug', $slug)->firstOrFail();

        $page = max(1, (int) $request->get('page', 1));
        $perPage = 10;

        $reviews = ProductReview::with('user:id,name')
            ->forProduct($product->id)
            ->latest()
            ->paginate($perPage, ['*'], 'page', $page);

        $counts = ProductReview::forProduct($product->id)
            ->selectRaw('rating, count(*) as count')
            ->groupBy('rating')
            ->pluck('count', 'rating');

        $total = (int) $counts->sum();
        $average = $total > 0
            ? round(ProductReview::forProduct($product->id)->avg('rating'), 1)
            : 0.0;

        $breakdown = [];
        for ($star = 5; $star >= 1; $star--) {
            $count = (int) ($counts[$star] ?? 0);
            $breakdown[] = [
                'rating' => $star,
                'count' => $count,
                'percentage' => $total > 0 ? round($count / $total * 100) : 0,
            ];
        }

        $myReview = null;
        if ($request->user()) {
            $myReview = ProductReview::with('user:id,name')
                ->forProduct($product->id)
                ->where('user_id', $request->user()->id)
                ->first();
        }

        return response()->json([
            'data' => ProductReviewResource::collection($reviews->items()),
            'summary' => [
                'average' => $average,
                'count' => $total,
                'breakdown' => $breakdown,
            ],
            'my_review' => $myReview ? new ProductReviewResource($myReview) : null,
            'current_page' => $reviews->currentPage(),
            'last_page' => $reviews->lastPage(),
            'per_page' => $reviews->perPage(),
            'total' => $reviews->total(),
        ]);
    }

    /**
     * Create or update the current user's review for a product.
     */
    public function store(Request $request, string $slug): ProductReviewResource
    {
        $product = Product::where('slug', $slug)->firstOrFail();

        $validated = $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'comment' => 'nullable|string|max:2000',
            'pros' => 'nullable|string|max:255',
            'cons' => 'nullable|string|max:255',
        ]);

        $review = ProductReview::updateOrCreate(
            ['user_id' => $request->user()->id, 'product_id' => $product->id],
            $validated
        );

        return new ProductReviewResource($review->load('user:id,name'));
    }

    /**
     * Delete the current user's review.
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $review = ProductReview::where('user_id', $request->user()->id)
            ->where('id', $id)
            ->firstOrFail();

        $review->delete();

        return response()->json([
            'message' => 'Review deleted',
        ]);
    }
}
