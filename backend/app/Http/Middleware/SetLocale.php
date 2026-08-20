<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Resolves the request locale from the frontend's X-Locale header (set from
 * the language cookie) so API resources can serve translated content.
 *
 * Albanian is the site's canonical language and the default: an absent or
 * unrecognised header means Albanian, never English, so a missing header can
 * never silently serve a half-translated catalog.
 */
class SetLocale
{
    public const SUPPORTED = ['sq', 'en'];

    public const DEFAULT = 'sq';

    public function handle(Request $request, Closure $next): Response
    {
        // Accept the query parameter as well as the header so server-rendered
        // and cached-by-URL requests can pin a locale without relying on a
        // header surviving every hop.
        $requested = $request->header('X-Locale') ?? $request->query('locale');

        $locale = is_string($requested) && in_array($requested, self::SUPPORTED, true)
            ? $requested
            : self::DEFAULT;

        app()->setLocale($locale);

        $response = $next($request);

        // Anything cached or proxied in front of the API must not serve an
        // Albanian body to an English reader, or vice versa.
        $response->headers->set('Content-Language', $locale);
        $response->headers->set('Vary', 'X-Locale', false);

        return $response;
    }
}
