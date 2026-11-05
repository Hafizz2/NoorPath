<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;

/** "Confirm your email" after signing up, in the learner's language (User::preferredLocale). */
class VerifyEmailAddress extends VerifyEmail
{
    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('Confirm your email for Rihla'))
            ->greeting(__('Assalamu alaikum, :name!', ['name' => $notifiable->name]))
            ->line(__('Welcome to Rihla. Please confirm that this is your email address.'))
            ->action(__('Confirm my email'), $this->verificationUrl($notifiable))
            ->line(__('The link works for 60 minutes. If you didn\'t create an account, you can ignore this email.'))
            ->salutation(__('— The Rihla team'));
    }
}
