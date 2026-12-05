<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class EstateActivityReport extends Model
{
    protected $fillable = [
        'estate_id',
        'created_by',
        'title',
        'date_from',
        'date_to',
        'include_visitor_passes',
        'include_levy_payments',
        'summary',
        'snapshot',
        'share_token',
        'shared_at',
    ];

    protected function casts(): array
    {
        return [
            'date_from' => 'date',
            'date_to' => 'date',
            'include_visitor_passes' => 'boolean',
            'include_levy_payments' => 'boolean',
            'summary' => 'array',
            'snapshot' => 'array',
            'shared_at' => 'datetime',
        ];
    }

    public function estate(): BelongsTo
    {
        return $this->belongsTo(Estate::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isShared(): bool
    {
        return filled($this->share_token) && $this->shared_at !== null;
    }

    public function ensureShareToken(): string
    {
        if (! filled($this->share_token)) {
            $this->forceFill([
                'share_token' => Str::random(48),
                'shared_at' => now(),
            ])->save();
        } elseif ($this->shared_at === null) {
            $this->forceFill(['shared_at' => now()])->save();
        }

        return (string) $this->share_token;
    }

    public function periodLabel(): string
    {
        return $this->date_from->format('M j, Y').' – '.$this->date_to->format('M j, Y');
    }
}
