<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class LoginOtpNotification extends Notification
{
    use Queueable;

    public function __construct(public readonly string $otp) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Your SanFin Hub login code')
            ->greeting('Hello '.$notifiable->name.',')
            ->line('Use this one-time code to sign in to SanFin Hub:')
            ->line($this->otp)
            ->line('This code expires in 10 minutes and can be used only once.')
            ->line('If you did not request this code, you can safely ignore this email.')
            ->salutation('SanFin Hub');
    }

    /**
     * @return array{purpose: string}
     */
    public function toArray(object $notifiable): array
    {
        return [
            'purpose' => 'login_otp',
        ];
    }
}
