<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Domain\Tenancy\Models\Organization;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

final class StaleStockReminderNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly Organization $organization,
        public readonly int $staleItems,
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
        return (new MailMessage)
            ->subject('Stale stock needs confirmation')
            ->line('Some inventory items for '.$this->organization->name.' have not been confirmed recently.')
            ->line('Stale items: '.$this->staleItems)
            ->action('Open pharmacy portal', rtrim((string) config('app.frontend_url'), '/'));
    }
}
