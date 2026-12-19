<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class UsernameReminder extends Notification
{
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Your SocialBoost username')
            ->line('Your username is '.$notifiable->username.'.')
            ->line('You can also sign in with your email address.')
            ->action('Sign in', route('login'))
            ->line('If you did not request this reminder, you can ignore this message.');
    }
}
