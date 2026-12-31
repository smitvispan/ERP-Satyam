<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class LoginOtp extends Notification
{
    public function __construct(public string $code) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)->subject('Satyam Metals | Password reset code')
            ->greeting('Reset your Satyam Metals password')
            ->line('Your verification code is '.$this->code.'.')
            ->line('This code expires in 5 minutes. Never share it with anyone.')
            ->line('If you did not request a password reset, ignore this message.');
    }
}
