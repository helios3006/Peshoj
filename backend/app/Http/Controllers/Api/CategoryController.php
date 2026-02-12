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
     * Get all parent categories
     */
    public function index(): AnonymousResourceCollection
    {
        $categories = Cache::remember('categories.parents', 3600, function () {
            return Category::active()
                ->parents()
                ->get(['id', 'name', 'slug', 'icon']);
        });

        return CategoryResource::collection($categories);
    }

    /**
     * Get category with subcategories
     */
    public function show(string $slug): CategoryResource
    {
        $category = Cache::remember("category.detail.{$slug}", 3600, function () use ($slug) {
            return Category::with(['children' => function ($query) {
                $query->active();
            }])
                ->where('slug', $slug)
                ->active()
                ->firstOrFail();
        });

        return new CategoryResource($category);
    }
}
