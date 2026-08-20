<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Verifies the shared X-Scraper-Secret header on the /api/internal/* routes
 * the scraper container calls after each scrape cycle — the shared-secret
 * equivalent of the per-store VerifyPartnerWebhookSignature.
 */
class VerifyScraperSecret
{
    public function handle(Request $request, Closure $next): Response
    {
        $secret = $request->header('X-Scraper-Secret');

        if (! is_string($secret) || ! hash_equals(config('services.scraper.secret'), $secret)) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        return $next($request);
    }
}
