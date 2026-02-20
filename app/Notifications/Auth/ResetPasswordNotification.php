<?php

namespace App\Notifications\Auth;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * ResetPasswordNotification
 *
 * Dikirim via queue (ShouldQueue) supaya request tidak blocking.
 * Template email ada di: resources/views/emails/auth/reset-password.blade.php
 */
class ResetPasswordNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(private readonly string $token)
    {
        $this->queue = 'emails';
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $resetUrl    = route('password.reset', ['token' => $this->token, 'email' => $notifiable->email]);
        $expiresMins = config('auth.passwords.users.expire', 60);

        return (new MailMessage)
            ->subject('[' . config('app.name') . '] Reset Password Akun Anda')
            ->view('emails.auth.reset-password', [
                'user'        => $notifiable,
                'resetUrl'    => $resetUrl,
                'expiresMins' => $expiresMins,
                'appName'     => config('app.name'),
            ]);
    }
}
