<?php

namespace App\Models;

use App\Models\Concerns\HasLocalizedFields;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;

/**
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property string|null $description
 * @property string|null $icon
 * @property string|null $image
 * @property int|null $parent_id
 * @property int $order
 * @property bool $is_active
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, Category> $children
 * @property-read int|null $children_count
 * @property-read Category|null $parent
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Product> $products
 * @property-read int|null $products_count
 *
 * @method static Builder<static>|Category active()
 * @method static Builder<static>|Category newModelQuery()
 * @method static Builder<static>|Category newQuery()
 * @method static Builder<static>|Category parents()
 * @method static Builder<static>|Category query()
 * @method static Builder<static>|Category whereCreatedAt($value)
 * @method static Builder<static>|Category whereDescription($value)
 * @method static Builder<static>|Category whereIcon($value)
 * @method static Builder<static>|Category whereId($value)
 * @method static Builder<static>|Category whereIsActive($value)
 * @method static Builder<static>|Category whereName($value)
 * @method static Builder<static>|Category whereOrder($value)
 * @method static Builder<static>|Category whereParentId($value)
 * @method static Builder<static>|Category whereSlug($value)
 * @method static Builder<static>|Category whereUpdatedAt($value)
 *
 * @mixin \Eloquent
 */
class Category extends Model
{
    use HasLocalizedFields;

    protected $fillable = [
        'name',
        'name_en',
        'slug',
        'description',
        'description_en',
        'parent_id',
        'icon',
        'image',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * The category name in the request's locale, falling back to Albanian
     * when no English translation exists yet (see taxonomy:translate).
     */
    public function getDisplayNameAttribute(): string
    {
        return $this->localized('name') ?? $this->name;
    }

    /**
     * The category description in the request's locale, falling back to
     * Albanian when untranslated.
     */
    public function getDisplayDescriptionAttribute(): ?string
    {
        return $this->localized('description');
    }

    /**
     * Boot the model and register event listeners
     */
    protected static function booted(): void
    {
        static::saved(function (Category $category) {
            Cache::forget('categories.parents');
            Category::forgetDescendantCaches($category->id, $category->parent_id);
            Category::forgetAncestorCaches($category->slug, $category->parent_id);
        });

        static::deleted(function (Category $category) {
            Cache::forget('categories.parents');
            Category::forgetDescendantCaches($category->id, $category->parent_id);
            Category::forgetAncestorCaches($category->slug, $category->parent_id);
        });
    }

    /**
     * Get the parent category
     *
     * @return BelongsTo<Category, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }

    /**
     * Get child categories
     *
     * @return HasMany<Category, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(Category::class, 'parent_id');
    }

    /**
     * Get products in this category
     *
     * @return HasMany<Product, $this>
     */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    /**
     * Scope to only get active categories
     *
     * @param  Builder<Category>  $query
     * @return Builder<Category>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope to get parent categories
     *
     * @param  Builder<Category>  $query
     * @return Builder<Category>
     */
    public function scopeParents(Builder $query): Builder
    {
        return $query->whereNull('parent_id');
    }

    /**
     * Clear cache for a category slug and all its ancestors.
     */
    private static function forgetAncestorCaches(string $slug, ?int $parentId): void
    {
        Cache::forget("category.detail.{$slug}");
        $currentParentId = $parentId;
        while ($currentParentId !== null) {
            $parent = static::find($currentParentId);
            if ($parent === null) {
                break;
            }
            Cache::forget("category.detail.{$parent->slug}");
            $currentParentId = $parent->parent_id;
        }
    }

    /**
     * Clear descendant ID caches for a category and all its ancestors.
     */
    private static function forgetDescendantCaches(int $id, ?int $parentId): void
    {
        Cache::forget("category.descendants.{$id}");
        $currentParentId = $parentId;
        while ($currentParentId !== null) {
            Cache::forget("category.descendants.{$currentParentId}");
            $parent = static::find($currentParentId);
            if ($parent === null) {
                break;
            }
            $currentParentId = $parent->parent_id;
        }
    }

    /**
     * Recursively collect all descendant category IDs for a given parent ID.
     * Result is cached for 1 hour — cleared automatically when any category changes.
     *
     * @return array<int>
     */
    public static function allDescendantIdsFor(int $id): array
    {
        /** @var array<int> */
        return Cache::remember("category.descendants.{$id}", 3600, function () use ($id) {
            $ids = [];
            /** @var array<int> $children */
            $children = static::where('parent_id', $id)->pluck('id')->all();
            foreach ($children as $childId) {
                $ids[] = $childId;
                $ids = array_merge($ids, static::allDescendantIdsFor($childId));
            }

            return $ids;
        });
    }
}
