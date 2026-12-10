<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Domain\Tenancy\Models\Invitation;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

final class StaffInvitationNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly Invitation $invitation,
        public readonly string $token,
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
        $url = rtrim((string) config('app.frontend_url'), '/')
            .'/accept-invite?token='.urlencode($this->token);

        return (new MailMessage)
            ->subject('Invitation to '.$this->invitation->organization->name)
            ->line('You have been invited to join '.$this->invitation->organization->name.' on PharmaSpot.')
            ->line('Role: '.$this->invitation->role->value)
            ->action('Accept invitation', $url)
            ->line('This invitation expires on '.$this->invitation->expires_at->toDayDateTimeString().'.');
    }
}
