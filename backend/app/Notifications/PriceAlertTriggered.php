<?php

namespace App\Notifications;

use App\Enums\PriceAlertType;
use App\Models\PriceAlert;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PriceAlertTriggered extends Notification
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct(
        public PriceAlert $alert,
        public float $currentPrice,
    ) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $product = $this->alert->product;
        $url = rtrim(config('app.frontend_url'), '/').'/product/'.$product->slug;

        $message = (new MailMessage)
            ->subject("Çmimi u ul: {$product->name}")
            ->greeting("Përshëndetje {$notifiable->name}!");

        if ($this->alert->alert_type === PriceAlertType::PRICE_DROP) {
            $message->line("Çmimi i produktit \"{$product->name}\" ka rënë që nga alarmi yt i fundit.");
        } else {
            $message->line("Çmimi i produktit \"{$product->name}\" ka arritur alarmin që kishe vendosur.")
                ->line('Çmimi që dëshiroje: '.number_format((float) $this->alert->target_price, 0, ',', '.').' L');
        }

        return $message
            ->line('Çmimi aktual: '.number_format($this->currentPrice, 0, ',', '.').' L')
            ->action('Shiko produktin', $url)
            ->line('Faleminderit që përdor Peshoj!');
    }
}
