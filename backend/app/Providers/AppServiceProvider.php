<?php

namespace App\Providers;

use Anthropic\Client as AnthropicClient;
use App\Contracts\ProductCopywriter;
use App\Models\User;
use App\Services\GeminiCopywriterService;
use App\Services\ProductCopywriterService;
use Dedoc\Scramble\Scramble;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use RuntimeException;
use Spatie\Health\Checks\Checks\DebugModeCheck;
use Spatie\Health\Checks\Checks\EnvironmentCheck;
use Spatie\Health\Checks\Checks\OptimizedAppCheck;
use Spatie\Health\Facades\Health;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(AnthropicClient::class, function () {
            return new AnthropicClient(apiKey: config('services.anthropic.api_key'));
        });

        $this->app->bind(ProductCopywriter::class, function () {
            return match (config('services.copywriter.driver')) {
                'gemini' => new GeminiCopywriterService(
                    apiKey: config('services.gemini.api_key'),
                    model: config('services.gemini.model'),
                ),
                'anthropic' => $this->app->make(ProductCopywriterService::class),
                default => throw new RuntimeException(
                    "Unknown COPYWRITER_DRIVER '".config('services.copywriter.driver')."' — expected 'anthropic' or 'gemini'."
                ),
            };
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Health::checks([
            OptimizedAppCheck::new(),
            DebugModeCheck::new(),
            EnvironmentCheck::new(),
        ]);

        // Discover policies automatically
        Gate::guessPolicyNamesUsing(function (string $modelClass) {
            return 'App\\Policies\\'.class_basename($modelClass).'Policy';
        });

        Gate::before(function (User $user, string $ability) {
            return $user->hasRole('admin') ? true : null;
        });

        Scramble::routes(function (Route $route) {
            return str_starts_with($route->uri(), 'api/')
                && ! str_starts_with($route->uri(), 'api/internal');
        });

        // API-only app: point the built-in reset notification at the
        // frontend's reset page instead of a (nonexistent) Blade view.
        ResetPassword::createUrlUsing(function (User $notifiable, string $token) {
            return config('app.frontend_url')
                .'/reset-password?token='.$token
                .'&email='.urlencode($notifiable->getEmailForPasswordReset());
        });
    }
}
