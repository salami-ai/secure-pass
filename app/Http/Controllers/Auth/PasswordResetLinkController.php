<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;

class PasswordResetLinkController extends Controller
{
    public function create(): View
    {
        return view('auth.forgot-password');
    }

    public function store(Request $request, AuditLogger $audit): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        $account = User::query()->where('email', $request->string('email'))->first();

        $status = Password::sendResetLink(
            $request->only('email')
        );

        if ($status === Password::RESET_LINK_SENT) {
            $audit->record(
                $account,
                'auth.password_reset_requested',
                $account
                    ? $account->name.' requested a password reset'
                    : 'Password reset requested for an unknown email',
                $account?->estate_id,
                $account,
            );
        }

        return $status === Password::RESET_LINK_SENT
            ? back()->with('status', __($status))
            : back()->withErrors(['email' => __($status)]);
    }
}
