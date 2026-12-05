<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EstateAccessRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'contact_name',
        'contact_email',
        'contact_phone',
        'estate_name',
        'city',
        'state',
        'approximate_units',
        'requested_plan',
        'requested_billing_interval',
        'wants_sms_addon',
        'message',
        'status',
        'admin_notes',
        'reviewed_by',
        'reviewed_at',
        'estate_id',
        'estate_admin_user_id',
        'source',
    ];

    protected function casts(): array
    {
        return [
            'wants_sms_addon' => 'boolean',
            'reviewed_at' => 'datetime',
            'approximate_units' => 'integer',
        ];
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function estate(): BelongsTo
    {
        return $this->belongsTo(Estate::class);
    }

    public function estateAdmin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'estate_admin_user_id');
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }

    public function isRejected(): bool
    {
        return $this->status === 'rejected';
    }
}
