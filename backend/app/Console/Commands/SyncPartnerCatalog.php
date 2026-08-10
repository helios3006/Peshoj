<?php

namespace App\Console\Commands;

use App\Contracts\PartnerApiClient;
use App\Models\Store;
use App\Services\PartnerProductSyncService;
use Illuminate\Console\Command;

/**
 * Pulls a partner store's full catalog via its configured PartnerApiClient
 * and upserts it through the same sync path the webhook controller uses.
 * Run once for backfill when a store first moves off scraping, then on a
 * schedule as a reconciliation safety net alongside webhooks — a missed
 * webhook event self-heals on the next run.
 *
 * There is no generic PartnerApiClient implementation: every partner's real
 * API shape differs, so a concrete class must be written and registered in
 * config/partner_integrations.php before this command can run for a store.
 */
class SyncPartnerCatalog extends Command
{
    protected $signature = 'partners:sync-catalog {store : Store slug}';

    protected $description = "Backfill/reconcile a partner store's catalog via its configured API client.";

    public function handle(PartnerProductSyncService $syncService): int
    {
        $slug = $this->argument('store');
        $store = Store::where('slug', $slug)->first();

        if (! $store) {
            $this->error("Store '{$slug}' not found.");

            return self::FAILURE;
        }

        $clientClass = config("partner_integrations.clients.{$slug}");

        if (! is_string($clientClass) || ! is_subclass_of($clientClass, PartnerApiClient::class)) {
            $this->error("No PartnerApiClient implementation configured for store '{$slug}'. Add one to config/partner_integrations.php.");

            return self::FAILURE;
        }

        /** @var PartnerApiClient $client */
        $client = app($clientClass);

        $this->info("Fetching catalog for {$store->name}...");
        $items = $client->fetchProducts($store);

        $this->info("Fetched {$items->count()} item(s), syncing...");
        $stats = $syncService->sync($store, $items);

        $this->info("Done: {$stats['inserted']} inserted, {$stats['updated']} updated, {$stats['skipped']} skipped.");

        return self::SUCCESS;
    }
}
