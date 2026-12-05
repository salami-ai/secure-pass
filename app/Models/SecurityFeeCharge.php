<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SecurityFeeCharge extends Model
{
    protected $fillable = [
        'estate_id',
        'security_fee_plan_id',
        'user_id',
        'period',
        'amount',
        'currency',
        'status',
        'due_at',
        'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'due_at' => 'datetime',
            'paid_at' => 'datetime',
        ];
    }

    public function estate(): BelongsTo
    {
        return $this->belongsTo(Estate::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(SecurityFeePlan::class, 'security_fee_plan_id');
    }

    public function resident(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(SecurityFeePayment::class);
    }

    public function pendingReviewPayment(): HasOne
    {
        return $this->hasOne(SecurityFeePayment::class)->ofMany(
            ['id' => 'max'],
            fn ($query) => $query->where('status', 'pending')->where('provider', 'receipt')
        );
    }

    public function successfulPayment(): HasOne
    {
        return $this->hasOne(SecurityFeePayment::class)->ofMany(
            ['id' => 'max'],
            fn ($query) => $query->where('status', 'success')
        );
    }

    public function paymentMethodLabel(): string
    {
        $method = $this->successfulPayment?->method
            ?? ($this->isPendingReview() ? $this->pendingReviewPayment?->method : null);

        if (! filled($method)) {
            return '—';
        }

        return str($method)->headline()->toString();
    }

    public function isDue(): bool
    {
        return $this->status === 'due';
    }

    public function isPendingReview(): bool
    {
        return $this->status === 'pending_review';
    }

    public function markPendingReview(): void
    {
        $this->forceFill([
            'status' => 'pending_review',
        ])->save();
    }

    public function markPaid(?\DateTimeInterface $paidAt = null): void
    {
        $this->forceFill([
            'status' => 'paid',
            'paid_at' => $paidAt ?? now(),
        ])->save();
    }

    public function reopen(): void
    {
        $this->forceFill([
            'status' => 'due',
            'paid_at' => null,
        ])->save();
    }

    public function periodLabel(): string
    {
        return self::formatPeriod($this->period);
    }

    public static function formatPeriod(?string $period): string
    {
        if (! is_string($period) || $period === '') {
            return '—';
        }

        try {
            return \Illuminate\Support\Carbon::createFromFormat('!Y-m', $period)->format('F Y');
        } catch (\Throwable) {
            return $period;
        }
    }
}
