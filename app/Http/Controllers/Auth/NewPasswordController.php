<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\AuditLogger;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\View\View;

class NewPasswordController extends Controller
{
    public function create(Request $request, string $token): View
    {
        $email = $request->string('email')->toString();
        $user = $email !== ''
            ? User::query()->where('email', $email)->first()
            : null;

        return view('auth.reset-password', [
            'token' => $token,
            'email' => $email,
            'isInvitation' => $user && ! $user->hasSetPassword(),
        ]);
    }

    public function store(Request $request, AuditLogger $audit): RedirectResponse
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::defaults()],
        ]);

        $user = User::query()->where('email', $request->string('email'))->first();
        $isInvitation = $user && ! $user->hasSetPassword();

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user) use ($request): void {
                $user->forceFill([
                    'password' => $request->string('password')->toString(),
                    'remember_token' => Str::random(60),
                    'password_set_at' => now(),
                ])->save();

                event(new PasswordReset($user));
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            if ($user) {
                $audit->record(
                    $user,
                    'auth.password_reset_failed',
                    $user->name.' could not reset their password',
                    $user->estate_id,
                    $user,
                );
            }

            return back()->withErrors(['email' => [__($status)]]);
        }

        $user = User::query()->where('email', $request->string('email'))->firstOrFail();
        $audit->record(
            $user,
            $isInvitation ? 'auth.password_created' : 'auth.password_reset',
            $isInvitation
                ? $user->name.' created a password'
                : $user->name.' reset their password',
            $user->estate_id,
            $user,
        );
        Auth::login($user);
        $request->session()->regenerate();

        $message = $isInvitation
            ? ($user->needsEstateOnboarding()
                ? 'Password created. Let’s finish setting up '.$user->estate->name.'.'
                : 'Your password has been created. You are signed in.')
            : __($status);

        return redirect()->route($user->homeRouteName())->with('status', $message);
    }
}
