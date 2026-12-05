<?php

namespace App\Models;

use App\Jobs\SendUserInvitationEmail;
use App\Notifications\ResetPasswordNotification;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable([
    'estate_id',
    'name',
    'email',
    'phone',
    'unit_number',
    'role',
    'occupies_unit',
    'preferred_otp_channel',
    'whatsapp_number',
    'password',
    'password_set_at',
    'invitation_sent_at',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'password_set_at' => 'datetime',
            'invitation_sent_at' => 'datetime',
            'occupies_unit' => 'boolean',
        ];
    }

    public function estate(): BelongsTo
    {
        return $this->belongsTo(Estate::class);
    }

    public function securityFeeCharges(): HasMany
    {
        return $this->hasMany(SecurityFeeCharge::class);
    }

    public function outstandingLevyAmount(): int
    {
        if (! $this->isLiableForLevies() || ! $this->estate?->hasAddon('security_fees')) {
            return 0;
        }

        if (array_key_exists('outstanding_levy_amount', $this->attributes)) {
            return (int) ($this->attributes['outstanding_levy_amount'] ?? 0);
        }

        return (int) $this->securityFeeCharges()
            ->whereIn('status', ['due', 'pending_review'])
            ->sum('amount');
    }

    public function outstandingLevyLabel(): string
    {
        if (! $this->isLiableForLevies() || ! $this->estate?->hasAddon('security_fees')) {
            return '—';
        }

        $amount = $this->outstandingLevyAmount();

        return $amount > 0
            ? \App\Support\BillingPlans::formatAmount($amount)
            : 'Cleared';
    }

    public function hasSetPassword(): bool
    {
        return $this->password_set_at !== null;
    }

    public function markPasswordAsSet(): void
    {
        $this->forceFill([
            'password_set_at' => now(),
        ])->save();
    }

    public function sendPasswordResetNotification($token): void
    {
        if (! $this->hasSetPassword()) {
            SendUserInvitationEmail::dispatch($this);

            return;
        }

        $this->notify(new ResetPasswordNotification($token));
    }

    public function isPlatformAdmin(): bool
    {
        return $this->role === 'platform_admin';
    }

    public function isEstateAdmin(): bool
    {
        return $this->role === 'estate_admin';
    }

    public function isGuard(): bool
    {
        return $this->role === 'guard';
    }

    public function isResident(): bool
    {
        return $this->role === 'resident';
    }

    public function occupiesUnit(): bool
    {
        return $this->isResident() || $this->occupies_unit;
    }

    public function isLiableForLevies(): bool
    {
        return $this->estate_id
            && ! $this->isPlatformAdmin()
            && ($this->isResident() || $this->occupies_unit);
    }

    public function scopeLiableForLevies($query)
    {
        return $query
            ->whereNotNull('estate_id')
            ->where(function ($query) {
                $query->where('role', 'resident')
                    ->orWhere('occupies_unit', true);
            });
    }

    public function canViewAuditTrail(): bool
    {
        return $this->isPlatformAdmin() || $this->isEstateAdmin();
    }

    public function needsEstateOnboarding(): bool
    {
        if (! $this->isEstateAdmin() || ! $this->estate_id) {
            return false;
        }

        $estate = $this->estate;

        return $estate !== null && ! $estate->hasCompletedOnboarding();
    }

    public function homeRouteName(): string
    {
        if ($this->isPlatformAdmin()) {
            return 'app.platform.overview';
        }

        if ($this->needsEstateOnboarding()) {
            return 'app.onboarding.show';
        }

        return 'app.dashboard';
    }
}
