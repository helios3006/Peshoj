<?php

namespace App\Jobs;

use App\Models\ClickLog;
use Illuminate\Foundation\Bus\Dispatchable;

/**
 * Writes a click_logs row after the HTTP response has already been sent to
 * the browser (see ClickTrackingController::redirect(), which dispatches
 * this via ->afterResponse()), so the redirect to the store isn't held up
 * waiting on a database round-trip — the browser gets the 302 immediately;
 * the log write happens invisibly a moment later in the same process.
 *
 * Deliberately not a queued (ShouldQueue) job: there's no persistent queue
 * worker running in this stack, and this doesn't need cross-process
 * durability — it only needs to not block the redirect response.
 */
class LogProductClick
{
    use Dispatchable;

    /**
     * @param array<string, mixed> $attributes
     */
    public function __construct(
        private readonly array $attributes,
    ) {}

    public function handle(): void
    {
        ClickLog::create($this->attributes);
    }
}
