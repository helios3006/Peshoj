<?php

namespace App\Http\Controllers;

use App\Jobs\LogProductClick;
use App\Models\ClickLog;
use App\Models\ProductPrice;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

/**
 * Outbound-click and conversion tracking for "Shih në {store}" links.
 *
 * Flow: a click on a store link goes through redirect() first, which logs
 * the click, sets a cookie carrying the click's token, then sends the
 * browser on to the store with a ?ref=peshoj marker. If the store places
 * the 1x1 pixel from conversion() on their order confirmation page, that
 * request carries the same cookie back (third-party, so it requires the
 * store's site to be HTTPS and the browser to allow it — some browsers'
 * third-party-cookie restrictions mean this won't catch every conversion,
 * but it's the standard best-effort approach affiliate tracking uses), and
 * the matching click_logs row gets marked converted.
 */
class ClickTrackingController extends Controller
{
    private const CLICK_COOKIE_NAME = 'peshoj_click_id';

    private const CLICK_COOKIE_MINUTES = 60 * 24 * 30; // 30 days

    public function redirect(Request $request, ProductPrice $price): RedirectResponse
    {
        $clickToken = (string) Str::uuid();

        // Deferred until after the redirect response is already on its way
        // to the browser — see LogProductClick's docblock for why this
        // isn't a queued job instead.
        dispatch(new LogProductClick([
            'click_token' => $clickToken,
            'product_price_id' => $price->id,
            'product_id' => $price->product_id,
            'store_id' => $price->store_id,
            'user_id' => $request->user()?->id,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'referrer' => $request->header('referer'),
        ]))->afterResponse();

        $destination = $this->appendRefParam($price->product_url, 'peshoj');

        $trackingCookie = cookie(
            self::CLICK_COOKIE_NAME,
            $clickToken,
            self::CLICK_COOKIE_MINUTES,
            '/',
            null,
            (bool) config('session.secure'),
            true,
            false,
            'none',
        );

        return redirect()->away($destination)->cookie($trackingCookie);
    }

    public function conversion(Request $request): Response
    {
        $clickToken = $request->cookie(self::CLICK_COOKIE_NAME);

        if (is_string($clickToken)) {
            $value = $request->query('value');
            $orderId = $request->query('order_id');

            ClickLog::where('click_token', $clickToken)
                ->whereNull('converted_at')
                ->update([
                    'converted_at' => now(),
                    'conversion_value' => is_numeric($value) ? (float) $value : null,
                    'order_id' => is_string($orderId) ? mb_substr($orderId, 0, 255) : null,
                ]);
        }

        return $this->transparentPixelResponse();
    }

    private function appendRefParam(string $url, string $ref): string
    {
        $separator = str_contains($url, '?') ? '&' : '?';

        return "{$url}{$separator}ref={$ref}";
    }

    private function transparentPixelResponse(): Response
    {
        $gif = base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBTAA7');

        return response($gif, 200)
            ->header('Content-Type', 'image/gif')
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate');
    }
}
