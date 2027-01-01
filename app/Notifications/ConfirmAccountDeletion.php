<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ConfirmAccountDeletion extends Notification
{
    public function __construct(public readonly string $url) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Confirm your CloudFolio account deletion')
            ->line('A request was made to delete your CloudFolio account and its data.')
            ->action('Review account deletion', $this->url)
            ->line('This link expires in 30 minutes. If you did not make this request, you can ignore this email.');
    }
}
