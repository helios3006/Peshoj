<?php

namespace App\Notifications;

use App\Models\StoreRegistration;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Sent to every admin when a store submits the "/shit" (sell) registration
 * form, so staff don't need to keep checking the Filament admin manually.
 */
class StoreRegistrationSubmitted extends Notification
{
    use Queueable;

    public function __construct(
        public StoreRegistration $registration,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $registration = $this->registration;
        $url = rtrim(config('app.url'), '/')."/admin/store-registrations/{$registration->id}/edit";

        $message = (new MailMessage)
            ->subject("Aplikim i ri për shitës: {$registration->store_name}")
            ->greeting('Aplikim i ri për regjistrim dyqani!')
            ->line("Dyqani: {$registration->store_name}")
            ->line("Website: {$registration->website_url}")
            ->line("Kontakti: {$registration->contact_name} ({$registration->contact_email})");

        if ($registration->contact_phone) {
            $message->line("Telefoni: {$registration->contact_phone}");
        }

        if ($registration->category) {
            $message->line("Kategoria: {$registration->category}");
        }

        if ($registration->message) {
            $message->line("Mesazhi: {$registration->message}");
        }

        return $message
            ->action('Shiko aplikimin', $url)
            ->line('Faleminderit që përdor Peshoj!');
    }
}
