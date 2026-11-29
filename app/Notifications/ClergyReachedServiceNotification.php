<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ClergyReachedServiceNotification extends Notification
{
    public function __construct(
        private readonly int $clergy_id,
        private readonly string $clergy_name,
    ) {
    }

    /**
     * Database muna, tapos mail.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage())
            ->subject('Clergy reached their end of service')
            ->greeting('Hello!')
            ->line($this->message())
            ->line('Please add the new clergy in the admin dashboard.')
            ->action('View clergies', url('/admin/clergies'));
    }

    /**
     * Laman ng `notifications.data`: clergy_id, clergy_name, message.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'clergy_id' => $this->clergy_id,
            'clergy_name' => $this->clergy_name,
            'message' => $this->message(),
        ];
    }

    private function message(): string
    {
        return "{$this->clergy_name} has reached their 3 years of service.";
    }
}