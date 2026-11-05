<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;

/** "Reset your password" email, in the learner's language (User::preferredLocale). */
class ResetPasswordLink extends ResetPassword
{
    public function toMail($notifiable): MailMessage
    {
        $url = route('password.reset', ['token' => $this->token, 'email' => $notifiable->getEmailForPasswordReset()]);
        $minutes = config('auth.passwords.'.config('auth.defaults.passwords').'.expire');

        return (new MailMessage)
            ->subject(__('Reset your Rihla password'))
            ->greeting(__('Assalamu alaikum, :name!', ['name' => $notifiable->name]))
            ->line(__('Someone asked to reset the password of your Rihla account. If it was you, choose a new password here:'))
            ->action(__('Choose a new password'), $url)
            ->line(__('The link works for :count minutes. If you didn\'t ask for this, ignore this email — your password stays the same.', ['count' => $minutes]))
            ->salutation(__('— The Rihla team'));
    }
}
