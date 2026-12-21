<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Support\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('app.profile.edit', [
            'user' => $request->user(),
        ]);
    }

    public function update(Request $request, AuditLogger $audit): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:180', 'unique:users,email,'.$user->id],
            'phone' => ['nullable', 'string', 'max:40'],
            'unit_number' => ['nullable', 'string', 'max:40'],
            'preferred_otp_channel' => ['required', 'in:whatsapp,whatsapp_share,sms'],
            'whatsapp_number' => ['nullable', 'string', 'max:40'],
        ]);

        $changes = $audit->diff($user, $validated);
        $user->update($validated);

        if ($changes !== []) {
            $audit->record(
                $user,
                'settings.profile_updated',
                $user->name.' updated their profile',
                $user->estate_id,
                $user,
                $changes,
            );
        }

        return back()->with('status', 'Profile updated.');
    }

    public function updatePassword(Request $request, AuditLogger $audit): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $user = $request->user();

        if (! Hash::check($validated['current_password'], $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => 'The current password is incorrect.',
            ]);
        }

        $user->update([
            'password' => $validated['password'],
            'password_set_at' => now(),
        ]);

        $audit->record(
            $user,
            'settings.password_changed',
            $user->name.' changed their password',
            $user->estate_id,
            $user,
        );

        return back()->with('status', 'Password updated.');
    }
}
