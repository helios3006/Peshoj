<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirectResponse;

class GoogleAuthController extends Controller
{
    /**
     * Redirect the browser to Google's OAuth consent screen.
     */
    public function redirect(Request $request): SymfonyRedirectResponse
    {
        $request->session()->put('oauth_redirect', $this->sanitizeRedirectPath($request->query('redirect_uri')));

        return Socialite::driver('google')->redirect();
    }

    /**
     * Handle Google's OAuth callback: log the user in (creating or linking
     * the account as needed) and redirect back to the frontend.
     */
    public function callback(Request $request): RedirectResponse
    {
        $frontendUrl = rtrim(config('app.frontend_url'), '/');

        try {
            /** @var SocialiteUser $googleUser */
            $googleUser = Socialite::driver('google')->user();
        } catch (\Throwable $e) {
            return redirect()->away("{$frontendUrl}/?login=error");
        }

        $user = User::where('google_id', $googleUser->getId())->first();

        if (! $user) {
            $user = User::where('email', $googleUser->getEmail())->first();

            if ($user) {
                $user->update(['google_id' => $googleUser->getId()]);
            } else {
                $user = User::create([
                    'name' => $googleUser->getName() ?: $googleUser->getNickname() ?: 'User',
                    'email' => $googleUser->getEmail(),
                    'google_id' => $googleUser->getId(),
                    'email_verified_at' => now(),
                ]);
            }
        }

        Auth::login($user);
        $request->session()->regenerate();

        $path = $request->session()->pull('oauth_redirect', '/');
        $separator = str_contains($path, '?') ? '&' : '?';

        return redirect()->away("{$frontendUrl}{$path}{$separator}login=success");
    }

    /**
     * Only allow a same-app relative path through — never an absolute URL
     * or a protocol-relative "//host" one, since this value round-trips
     * through the session and back into a redirect.
     */
    private function sanitizeRedirectPath(?string $path): string
    {
        if (! $path || ! Str::startsWith($path, '/') || Str::startsWith($path, '//')) {
            return '/';
        }

        return $path;
    }
}
