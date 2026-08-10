<?php

namespace App\Console\Commands;

use App\Enums\PriceAlertType;
use App\Models\PriceAlert;
use App\Notifications\PriceAlertTriggered;
use Illuminate\Console\Command;

class CheckPriceAlerts extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'price-alerts:check';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Check active price alerts against current prices and notify users whose target has been reached';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $alerts = PriceAlert::with(['user', 'product.prices'])
            ->active()
            ->get();

        $triggeredCount = 0;

        foreach ($alerts as $alert) {
            $lowestPrice = $alert->product->prices()
                ->where('is_available', true)
                ->min('price');

            if ($lowestPrice === null) {
                continue;
            }

            $thresholdReached = $alert->condition === 'below'
                ? (float) $lowestPrice < (float) $alert->target_price
                : (float) $lowestPrice <= (float) $alert->target_price;

            if (! $thresholdReached) {
                continue;
            }

            if ($alert->alert_type === PriceAlertType::PRICE_DROP) {
                $alert->recordDropNotification((float) $lowestPrice);
            } else {
                $alert->markAsTriggered();
            }

            $alert->user->notify(new PriceAlertTriggered($alert, (float) $lowestPrice));
            $triggeredCount++;
        }

        $this->info("Checked {$alerts->count()} active alert(s), triggered {$triggeredCount}.");

        return self::SUCCESS;
    }
}
