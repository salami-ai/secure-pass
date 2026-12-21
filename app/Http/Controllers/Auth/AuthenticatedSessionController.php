<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(Request $request, AuditLogger $audit): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $account = User::query()->where('email', $credentials['email'])->first();

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            $audit->record(
                $account,
                'auth.login_failed',
                $account
                    ? $account->name.' failed to sign in'
                    : 'Failed sign-in for an unknown email',
                $account?->estate_id,
                $account,
            );

            throw ValidationException::withMessages([
                'email' => 'These credentials do not match our records.',
            ]);
        }

        $request->session()->regenerate();

        $user = $request->user();
        $audit->record(
            $user,
            'auth.login',
            $user->name.' signed in',
            $user->estate_id,
            $user,
        );

        return redirect()->intended(route($user->homeRouteName()));
    }

    public function destroy(Request $request, AuditLogger $audit): RedirectResponse
    {
        $user = $request->user();

        if ($user) {
            $audit->record(
                $user,
                'auth.logout',
                $user->name.' signed out',
                $user->estate_id,
                $user,
            );
        }

        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
