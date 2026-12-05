<?php

namespace App\Support;

use App\Jobs\SendUserInvitationEmail;
use App\Models\Estate;
use App\Models\Gate;
use App\Models\User;
use Illuminate\Support\Str;

class EstateStaffInviter
{
    /**
     * @param  array{name: string, email: string, role: string, phone?: ?string, unit_number?: ?string, preferred_otp_channel?: ?string}  $attributes
     */
    public function invite(Estate $estate, array $attributes): User
    {
        $phone = filled($attributes['phone'] ?? null)
            ? (PhoneNumber::toE164((string) $attributes['phone']) ?: $attributes['phone'])
            : null;

        $user = User::create([
            'estate_id' => $estate->id,
            'name' => $attributes['name'],
            'email' => $attributes['email'],
            'phone' => $phone,
            'whatsapp_number' => $phone,
            'unit_number' => $attributes['unit_number'] ?? null,
            'role' => $attributes['role'],
            'preferred_otp_channel' => $attributes['preferred_otp_channel'] ?? $estate->default_otp_channel ?? 'whatsapp_share',
            'password' => Str::password(32),
            'password_set_at' => null,
        ]);

        SendUserInvitationEmail::dispatch($user);

        return $user;
    }

    public function createGate(Estate $estate, string $name, int $sortOrder = 0): Gate
    {
        return $estate->gates()->firstOrCreate(
            ['name' => trim($name)],
            ['sort_order' => $sortOrder, 'is_active' => true],
        );
    }
}
