<?php

namespace App\Models;

use App\Models\Concerns\HasLocalizedFields;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property string|null $description
 * @property string $website_url
 * @property string|null $logo_url
 * @property string $country
 * @property string|null $affiliate_id
 * @property numeric|null $commission_rate
 * @property bool $is_active
 * @property int $scraping_priority
 * @property string|null $last_scraped_at
 * @property string $integration_type
 * @property string|null $api_base_url
 * @property string|null $api_key
 * @property string|null $webhook_secret
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\PriceHistory> $priceHistories
 * @property-read int|null $price_histories_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\ProductPrice> $productPrices
 * @property-read int|null $product_prices_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\ClickLog> $clickLogs
 * @property-read int|null $click_logs_count
 *
 * @method static Builder<static>|Store active()
 * @method static Builder<static>|Store byPriority()
 * @method static Builder<static>|Store newModelQuery()
 * @method static Builder<static>|Store newQuery()
 * @method static Builder<static>|Store query()
 * @method static Builder<static>|Store whereAffiliateId($value)
 * @method static Builder<static>|Store whereCommissionRate($value)
 * @method static Builder<static>|Store whereCountry($value)
 * @method static Builder<static>|Store whereCreatedAt($value)
 * @method static Builder<static>|Store whereDescription($value)
 * @method static Builder<static>|Store whereId($value)
 * @method static Builder<static>|Store whereIsActive($value)
 * @method static Builder<static>|Store whereLastScrapedAt($value)
 * @method static Builder<static>|Store whereLogoUrl($value)
 * @method static Builder<static>|Store whereName($value)
 * @method static Builder<static>|Store whereScrapingPriority($value)
 * @method static Builder<static>|Store whereSlug($value)
 * @method static Builder<static>|Store whereUpdatedAt($value)
 * @method static Builder<static>|Store whereWebsiteUrl($value)
 *
 * @mixin \Eloquent
 */
class Store extends Model
{
    use HasLocalizedFields;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'description_en',
        'website_url',
        'logo_url',
        'commission_rate',
        'affiliate_network',
        'tracking_code',
        'is_active',
        'priority',
        'integration_type',
        'api_base_url',
        'api_key',
        'webhook_secret',
    ];

    protected $casts = [
        'commission_rate' => 'decimal:2',
        'is_active' => 'boolean',
        'priority' => 'integer',
        'api_key' => 'encrypted',
        'webhook_secret' => 'encrypted',
    ];

    /**
     * The store description in the request's locale, falling back to
     * Albanian when untranslated (see taxonomy:translate).
     */
    public function getDisplayDescriptionAttribute(): ?string
    {
        return $this->localized('description');
    }

    /**
     * Get product prices from this store
     *
     * @return HasMany<ProductPrice, $this>
     */
    public function productPrices(): HasMany
    {
        return $this->hasMany(ProductPrice::class);
    }

    /**
     * Get price histories from this store
     *
     * @return HasMany<PriceHistory, $this>
     */
    public function priceHistories(): HasMany
    {
        return $this->hasMany(PriceHistory::class);
    }

    /**
     * Outbound clicks to this store (see ClickLog / ClickTrackingController).
     *
     * @return HasMany<ClickLog, $this>
     */
    public function clickLogs(): HasMany
    {
        return $this->hasMany(ClickLog::class);
    }

    /**
     * Scope to only get active stores
     *
     * @param  Builder<Store>  $query
     * @return Builder<Store>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope to order by priority
     *
     * @param  Builder<Store>  $query
     * @return Builder<Store>
     */
    public function scopeByPriority(Builder $query): Builder
    {
        return $query->orderBy('priority', 'desc');
    }
}
