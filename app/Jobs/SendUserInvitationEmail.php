<?php

namespace App\Jobs;

use App\Mail\UserInvitationMail;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;

class SendUserInvitationEmail implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public User $user)
    {
        $this->onQueue('mail');
    }

    public function handle(): void
    {
        $user = $this->user->fresh(['estate']);

        if (! $user || $user->hasSetPassword()) {
            return;
        }

        $token = Password::broker()->createToken($user);
        $expiresInMinutes = (int) config('auth.passwords.'.config('auth.defaults.passwords').'.expire', 60);

        $setupUrl = url(route('password.reset', [
            'token' => $token,
            'email' => $user->getEmailForPasswordReset(),
        ], false));

        Mail::to($user->email)->send(new UserInvitationMail(
            user: $user,
            setupUrl: $setupUrl,
            expiresInMinutes: $expiresInMinutes,
        ));

        $user->forceFill([
            'invitation_sent_at' => now(),
        ])->save();
    }
}
