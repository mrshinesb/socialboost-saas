<?php

namespace App\Notifications;

use App\Services\EmailVerificationCodes;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class VerifyEmailCode extends Notification
{
    public function __construct(public readonly string $code) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('Your SocialBoost verification code'))
            ->view(['emails.verify', 'emails.verify-text'], [
                'code' => $this->code,
                'minutes' => EmailVerificationCodes::MINUTES,
            ]);
    }
}
