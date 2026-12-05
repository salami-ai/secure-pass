<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

class VisitorPass extends Model
{
    use HasFactory;

    protected $fillable = [
        'estate_id',
        'host_user_id',
        'visitor_name',
        'visitor_phone',
        'visit_purpose',
        'entry_method',
        'vehicle_make',
        'vehicle_color',
        'plate_number',
        'status',
        'otp_code',
        'preferred_otp_channel',
        'scheduled_for',
        'expires_at',
        'checked_in_at',
        'checked_out_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_for' => 'datetime',
            'expires_at' => 'datetime',
            'checked_in_at' => 'datetime',
            'checked_out_at' => 'datetime',
        ];
    }

    public function estate(): BelongsTo
    {
        return $this->belongsTo(Estate::class);
    }

    public function host(): BelongsTo
    {
        return $this->belongsTo(User::class, 'host_user_id');
    }

    public function accessEvents(): HasMany
    {
        return $this->hasMany(AccessEvent::class);
    }

    public function otpVerifications(): HasMany
    {
        return $this->hasMany(OtpVerification::class);
    }

    public function latestOtpVerification(): HasOne
    {
        return $this->hasOne(OtpVerification::class)->latestOfMany();
    }

    public function isOpenForHostChanges(): bool
    {
        return in_array($this->status, ['pending', 'approved'], true);
    }

    public function isApprovedForEntry(): bool
    {
        return $this->status === 'approved';
    }

    public function isCheckedIn(): bool
    {
        return $this->status === 'checked_in';
    }

    public function hasCompletedVisit(): bool
    {
        return in_array($this->status, ['checked_out', 'expired', 'denied'], true);
    }

    public function isPastExpiry(?Carbon $asOf = null): bool
    {
        if ($this->expires_at === null) {
            return false;
        }

        return $this->expires_at->lte($asOf ?? now());
    }

    public function isLateArrival(?Carbon $asOf = null): bool
    {
        $now = $asOf ?? now();

        return $this->status === 'approved'
            && $this->scheduled_for?->lte($now)
            && ! $this->isPastExpiry($now);
    }

    public function shouldExpire(): bool
    {
        return in_array($this->status, ['pending', 'approved'], true)
            && $this->isPastExpiry();
    }

    public function expireIfOverdue(): bool
    {
        if (! $this->shouldExpire()) {
            return false;
        }

        $this->forceFill(['status' => 'expired'])->save();

        return true;
    }

    public static function expireOverduePasses(?int $estateId = null): int
    {
        return static::query()
            ->when($estateId, fn ($query) => $query->where('estate_id', $estateId))
            ->whereIn('status', ['pending', 'approved'])
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->update(['status' => 'expired']);
    }

    public function canBeCheckedIn(): bool
    {
        return $this->isApprovedForEntry() && ! $this->isPastExpiry();
    }

    public function canBeCheckedOut(): bool
    {
        return $this->isCheckedIn();
    }

    public function isAwaitingHostApproval(): bool
    {
        return $this->status === 'pending';
    }

    public function checkInBlockReason(): ?string
    {
        if ($this->status === 'approved' && $this->isPastExpiry()) {
            return 'This pass has expired. Ask the host to issue a new pass.';
        }

        return match ($this->status) {
            'approved' => null,
            'pending' => 'This pass is still pending host approval.',
            'checked_in' => 'This visitor is already checked in and this pass cannot be reused.',
            'checked_out' => 'This pass was already used and checked out. It cannot be checked in again.',
            'expired' => 'This pass has expired. Ask the host to issue a new pass.',
            'denied' => 'This pass was cancelled or denied.',
            default => 'This pass cannot be checked in.',
        };
    }

    public static function generatePassCode(?int $estateId = null): string
    {
        $length = max(4, (int) config('otp.length', 6));

        do {
            $code = str_pad((string) random_int(0, (10 ** $length) - 1), $length, '0', STR_PAD_LEFT);
            $exists = static::query()
                ->when($estateId, fn ($query) => $query->where('estate_id', $estateId))
                ->where('otp_code', $code)
                ->exists();
        } while ($exists);

        return $code;
    }

    protected static function booted(): void
    {
        static::saving(function (VisitorPass $pass): void {
            if (blank($pass->otp_code)) {
                $pass->otp_code = static::generatePassCode($pass->estate_id);
            }

            if (blank($pass->expires_at) && filled($pass->scheduled_for)) {
                $pass->expires_at = Carbon::parse($pass->scheduled_for)->addHours(2);
            }
        });
    }

    public function canBeSharedOnWhatsApp(): bool
    {
        return $this->isOpenForHostChanges()
            && ! $this->isPastExpiry()
            && (bool) ($this->estate?->allow_resident_whatsapp_share ?? true);
    }

    public function isHost(?User $user): bool
    {
        return $user !== null && (int) $this->host_user_id === (int) $user->id;
    }

    public function canBeApprovedBy(?User $user): bool
    {
        if (! $user || ! $this->isAwaitingHostApproval()) {
            return false;
        }

        return $user->isPlatformAdmin() || $this->isHost($user);
    }

    public function canBeEditedBy(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        if ($user->isPlatformAdmin()) {
            return true;
        }

        return $this->isHost($user) && $this->isOpenForHostChanges();
    }

    public function canBeCancelledBy(?User $user): bool
    {
        if (! $user || ! $this->isOpenForHostChanges()) {
            return false;
        }

        return $user->isPlatformAdmin()
            || $this->isHost($user)
            || ($user->isEstateAdmin() && (int) $user->estate_id === (int) $this->estate_id);
    }

    public function canBeDeletedBy(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        if ($user->isPlatformAdmin()) {
            return true;
        }

        return $this->isHost($user) && $this->isOpenForHostChanges();
    }
}
