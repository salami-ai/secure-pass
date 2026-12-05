<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword as BaseResetPassword;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;

class ResetPasswordNotification extends BaseResetPassword implements ShouldQueue
{
    use Queueable;

    public function __construct(#[\SensitiveParameter] $token)
    {
        parent::__construct($token);

        $this->onQueue('mail');
    }

    public function toMail($notifiable): MailMessage
    {
        /** @var User $notifiable */
        $notifiable->loadMissing('estate');

        $url = $this->resetUrl($notifiable);
        $estateName = $notifiable->estate?->name;
        $expires = (int) config('auth.passwords.'.config('auth.defaults.passwords').'.expire', 60);

        $message = (new MailMessage)
            ->subject($estateName
                ? "Reset your {$estateName} Secure Pass password"
                : 'Reset your Secure Pass password')
            ->greeting('Hi '.$notifiable->name.',')
            ->line($estateName
                ? "We received a request to reset the password for your Secure Pass account at {$estateName}."
                : 'We received a request to reset the password for your Secure Pass account.')
            ->line('For your security, this link can only be used once and will expire in '.$expires.' minutes.')
            ->action('Reset password', $url)
            ->line('If you did not ask to reset your password, you can ignore this email. Your password will stay the same.')
            ->salutation($estateName
                ? $estateName.' · Powered by Secure Pass'
                : 'The Secure Pass team');

        if ($notifiable->estate?->contact_email) {
            $message->line('Need help? Contact '.$notifiable->estate->contact_email.'.');
        }

        return $message;
    }
}
