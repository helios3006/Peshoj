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
     * Get all parent categories with nested children
     */
    public function index(): AnonymousResourceCollection
    {
        $categories = Cache::remember('categories.parents', 3600, function () {
            return Category::active()
                ->parents()
                ->with(['children' => function ($query) {
                    $query->active()->with(['children' => function ($subQuery) {
                        $subQuery->active()->orderBy('order')->orderBy('name');
                    }])->orderBy('order')->orderBy('name');
                }])
                ->orderBy('order')
                ->orderBy('name')
                ->get();
        });

        return CategoryResource::collection($categories);
    }

    /**
     * Get category with nested subcategories
     */
    public function show(string $slug): CategoryResource
    {
        $category = Cache::remember("category.detail.{$slug}", 3600, function () use ($slug) {
            return Category::with(['children' => function ($query) {
                $query->active()->with(['children' => function ($subQuery) {
                    $subQuery->active()->orderBy('order')->orderBy('name');
                }])->orderBy('order')->orderBy('name');
            }])
                ->where('slug', $slug)
                ->active()
                ->firstOrFail();
        });

        return new CategoryResource($category);
    }
}
