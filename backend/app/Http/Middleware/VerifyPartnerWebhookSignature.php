<?php

namespace App\Http\Middleware;

use App\Models\Store;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Verifies an HMAC-SHA256 signature (hex, of the raw request body, using the
 * store's own webhook_secret) on inbound partner webhooks — the per-store
 * equivalent of the shared X-Scraper-Secret check on /internal/reindex.
 * Runs after route-model binding, so $request->route('store') is already
 * the resolved Store model.
 */
class VerifyPartnerWebhookSignature
{
    public function handle(Request $request, Closure $next): Response
    {
        $store = $request->route('store');

        if (! $store instanceof Store || ! $store->webhook_secret) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $signature = $request->header('X-Partner-Signature');
        $expected = hash_hmac('sha256', $request->getContent(), $store->webhook_secret);

        if (! is_string($signature) || ! hash_equals($expected, $signature)) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        return $next($request);
    }
}
