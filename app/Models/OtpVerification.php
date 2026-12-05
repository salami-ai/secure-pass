<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OtpVerification extends Model
{
    use HasFactory;

    protected $fillable = [
        'estate_id',
        'visitor_pass_id',
        'channel',
        'provider',
        'recipient',
        'code',
        'code_hash',
        'status',
        'provider_message_id',
        'provider_meta',
        'error_message',
        'sent_at',
        'verified_at',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'provider_meta' => 'array',
            'sent_at' => 'datetime',
            'verified_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function estate(): BelongsTo
    {
        return $this->belongsTo(Estate::class);
    }

    public function visitorPass(): BelongsTo
    {
        return $this->belongsTo(VisitorPass::class);
    }
}
