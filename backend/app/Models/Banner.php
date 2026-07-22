<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/**
 * @property int $id
 * @property string $page
 * @property string $image_path
 * @property string|null $title
 * @property string|null $subtitle
 * @property string|null $cta_label
 * @property string|null $cta_link
 * @property bool $is_active
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read string $image_url
 *
 * @method static Builder<static>|Banner active()
 * @method static Builder<static>|Banner onPage(string $page)
 * @method static Builder<static>|Banner newModelQuery()
 * @method static Builder<static>|Banner newQuery()
 * @method static Builder<static>|Banner query()
 *
 * @mixin \Eloquent
 */
class Banner extends Model
{
    protected $fillable = [
        'page',
        'image_path',
        'title',
        'subtitle',
        'cta_label',
        'cta_link',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * Only one banner may be active per page at a time.
     */
    protected static function booted(): void
    {
        static::saved(function (Banner $banner) {
            if ($banner->is_active) {
                static::where('page', $banner->page)
                    ->where('id', '!=', $banner->id)
                    ->update(['is_active' => false]);
            }
        });
    }

    public function getImageUrlAttribute(): string
    {
        return Storage::disk('public')->url($this->image_path);
    }

    /**
     * Scope to only get active banners
     *
     * @param  Builder<Banner>  $query
     * @return Builder<Banner>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope to get banners for a given page.
     *
     * Named `onPage`, not `forPage` — Eloquent's Builder::__call() resolves local
     * scopes before falling through to the base query builder, so a scope named
     * `forPage` would shadow Illuminate\Database\Query\Builder::forPage($page, $perPage),
     * which Filament's table pagination relies on internally.
     *
     * @param  Builder<Banner>  $query
     * @return Builder<Banner>
     */
    public function scopeOnPage(Builder $query, string $page): Builder
    {
        return $query->where('page', $page);
    }
}
