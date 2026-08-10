<?php

namespace App\Http\Controllers\Api;

use App\DataTransferObjects\PartnerProductData;
use App\Http\Controllers\Controller;
use App\Http\Requests\PartnerWebhookRequest;
use App\Models\Store;
use App\Services\PartnerProductSyncService;
use Illuminate\Http\JsonResponse;

/**
 * Receives price/stock push updates from partner stores that have moved off
 * scraping onto a direct API + webhook integration (see PartnerApiClient for
 * the pull/backfill side). Request authenticity is checked earlier, by
 * VerifyPartnerWebhookSignature on the route.
 */
class PartnerWebhookController extends Controller
{
    public function handlePriceUpdate(
        PartnerWebhookRequest $request,
        Store $store,
        PartnerProductSyncService $syncService
    ): JsonResponse {
        /** @var array<int, array<string, mixed>> $rawItems */
        $rawItems = $request->validated('items');

        $items = collect($rawItems)->map(fn (array $item) => PartnerProductData::fromArray($item));

        $stats = $syncService->sync($store, $items);

        return response()->json(['status' => 'ok', ...$stats]);
    }
}
