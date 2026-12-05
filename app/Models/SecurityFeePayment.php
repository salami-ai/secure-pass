<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SecurityFeePayment extends Model
{
    protected $fillable = [
        'estate_id',
        'security_fee_charge_id',
        'recorded_by',
        'amount',
        'currency',
        'method',
        'status',
        'provider',
        'reference',
        'provider_reference',
        'authorization_url',
        'notes',
        'receipt_path',
        'reviewed_by',
        'reviewed_at',
        'rejection_reason',
        'paid_at',
        'meta',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'paid_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'meta' => 'array',
        ];
    }

    public function estate(): BelongsTo
    {
        return $this->belongsTo(Estate::class);
    }

    public function charge(): BelongsTo
    {
        return $this->belongsTo(SecurityFeeCharge::class, 'security_fee_charge_id');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function isSuccessful(): bool
    {
        return $this->status === 'success';
    }

    public function isPendingReview(): bool
    {
        return $this->status === 'pending' && $this->provider === 'receipt';
    }
}
