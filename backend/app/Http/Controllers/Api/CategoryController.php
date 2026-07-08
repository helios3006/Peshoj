<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Cache;

class CategoryController extends Controller
{
    /**
     * Get all parent categories with nested children (up to 4 levels deep).
     */
    public function index(): AnonymousResourceCollection
    {
        $categories = Cache::remember('categories.parents', 3600, function () {
            return Category::active()
                ->parents()
                ->with(['children' => function ($q1) {
                    $q1->active()->orderBy('order')->orderBy('name')
                        ->with(['children' => function ($q2) {
                            $q2->active()->orderBy('order')->orderBy('name')
                                ->with(['children' => function ($q3) {
                                    $q3->active()->orderBy('order')->orderBy('name');
                                }]);
                        }]);
                }])
                ->orderBy('order')
                ->orderBy('name')
                ->get();
        });

        return CategoryResource::collection($categories);
    }

    /**
     * Get category with up to 3 levels of children and full ancestor chain.
     */
    public function show(string $slug): CategoryResource
    {
        $category = Cache::remember("category.detail.{$slug}", 3600, function () use ($slug) {
            return Category::with([
                'parent.parent.parent',
                'children' => function ($q1) {
                    $q1->active()->orderBy('order')->orderBy('name')
                        ->with(['children' => function ($q2) {
                            $q2->active()->orderBy('order')->orderBy('name')
                                ->with(['children' => function ($q3) {
                                    $q3->active()->orderBy('order')->orderBy('name');
                                }]);
                        }]);
                },
            ])
                ->where('slug', $slug)
                ->active()
                ->firstOrFail();
        });

        return new CategoryResource($category);
    }
}
