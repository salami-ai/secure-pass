<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SecurityFeePlan extends Model
{
    protected $fillable = [
        'estate_id',
        'name',
        'amount',
        'currency',
        'interval',
        'allow_online_payment',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'allow_online_payment' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function estate(): BelongsTo
    {
        return $this->belongsTo(Estate::class);
    }

    public function charges(): HasMany
    {
        return $this->hasMany(SecurityFeeCharge::class);
    }

    public function onlineCheckoutAvailable(): bool
    {
        return $this->allow_online_payment
            && $this->estate?->hasPaystackCredentials();
    }
}
