<?php

namespace App\Providers;

use AchyutN\FilamentLogViewer\Model\Log;
use Illuminate\Support\ServiceProvider;
use Laravel\Octane\Events\RequestReceived;

class OctaneLogViewerServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        // Only clear cache when accessing the log viewer, not on every request
        if (config('octane.server')) {
            $this->app['events']->listen(RequestReceived::class, function ($event): void {
                // Check if this request is for the log viewer
                if (str_contains($event->request->getPathInfo(), '/admin/logs')) {
                    // Clear PHP's file stat cache to ensure fresh reads
                    clearstatcache();

                    // Clear the log viewer's internal cache using reflection
                    $reflection = new \ReflectionClass(Log::class);
                    $property = $reflection->getProperty('cachedRows');
                    $property->setAccessible(true);
                    $property->setValue(null, null);
                }
            });
        }
    }
}
