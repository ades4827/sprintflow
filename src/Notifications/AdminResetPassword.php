<?php

namespace Ades4827\Sprintflow\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Lang;

class AdminResetPassword extends ResetPassword
{
    /**
     * Password broker of the admins (config/auth.php "passwords"), used for the link expiry.
     * Falls back to the default broker when it is not configured.
     */
    public static string $broker = 'admins';

    public function toMail($notifiable)
    {
        $url = url(route('admin.password.reset', ['token' => $this->token], false));

        $expire = config('auth.passwords.'.static::$broker.'.expire')
            ?? config('auth.passwords.'.config('auth.defaults.passwords').'.expire');

        return (new MailMessage)
            ->subject(Lang::get('Reset Password Notification'))
            ->line(Lang::get('You are receiving this email because we received a password reset request for your account.'))
            ->action(Lang::get('Reset Password'), $url)
            ->line(Lang::get('This password reset link will expire in :count minutes.', ['count' => $expire]))
            ->line(Lang::get('If you did not request a password reset, no further action is required.'));
    }
}
