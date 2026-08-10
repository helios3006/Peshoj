<?php

namespace App\Models;

use App\Enums\StoreRegistrationStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * A store's application to join Peshoj as a listed seller — submitted via
 * the public "/shit" (sell) page. Reviewed and actioned by staff in the
 * Filament admin; there is no public read endpoint.
 *
 * @property int $id
 * @property string $store_name
 * @property string $website_url
 * @property string $contact_name
 * @property string $contact_email
 * @property string|null $contact_phone
 * @property string|null $category
 * @property string|null $message
 * @property \App\Enums\StoreRegistrationStatus $status
 * @property string|null $admin_notes
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 *
 * @method static Builder<static>|StoreRegistration newModelQuery()
 * @method static Builder<static>|StoreRegistration newQuery()
 * @method static Builder<static>|StoreRegistration query()
 *
 * @mixin \Eloquent
 */
class StoreRegistration extends Model
{
    protected $fillable = [
        'store_name',
        'website_url',
        'contact_name',
        'contact_email',
        'contact_phone',
        'category',
        'message',
        'status',
        'admin_notes',
    ];

    protected $casts = [
        'status' => StoreRegistrationStatus::class,
    ];
}
