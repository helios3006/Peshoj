<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Partner API Clients
    |--------------------------------------------------------------------------
    |
    | Maps a store's slug to the concrete class implementing
    | App\Contracts\PartnerApiClient for that partner. Used by the
    | partners:sync-catalog command for the initial backfill and periodic
    | reconciliation. Add an entry here once a partner's own client class
    | exists — there is no generic implementation, since every partner's
    | actual API shape is different.
    |
    | 'some-store-slug' => \App\Services\PartnerIntegrations\SomeStoreApiClient::class,
    |
    */
    'clients' => [
        //
    ],
];
