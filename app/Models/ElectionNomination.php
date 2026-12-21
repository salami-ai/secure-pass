<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ElectionNomination extends Model
{
    public const POSITIONS = [
        'chairman' => 'Chairman',
        'vice_chairman' => 'Vice Chairman',
        'secretary' => 'Secretary',
        'financial_secretary' => 'Financial Secretary',
        'treasurer' => 'Treasurer',
        'publicity_secretary' => 'Publicity Secretary',
    ];

    public const STATUSES = [
        'pending' => 'Pending Review',
        'accepted' => 'Accepted',
        'rejected' => 'Rejected',
        'declined' => 'Declined',
    ];

    protected $fillable = [
        'election_id',
        'estate_id',
        'nominee_name',
        'nominee_unit',
        'nominee_contact',
        'position',
        'proposer_name',
        'proposer_unit',
        'seconder_name',
        'seconder_unit',
        'manifesto',
        'status',
        'rejection_reason',
        'reviewed_by',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'reviewed_at' => 'datetime',
        ];
    }

    public function election(): BelongsTo
    {
        return $this->belongsTo(Election::class);
    }

    public function estate(): BelongsTo
    {
        return $this->belongsTo(Estate::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function positionLabel(): string
    {
        return self::POSITIONS[$this->position] ?? $this->position;
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isAccepted(): bool
    {
        return $this->status === 'accepted';
    }

    public function isRejected(): bool
    {
        return $this->status === 'rejected';
    }

    public function isDeclined(): bool
    {
        return $this->status === 'declined';
    }

    public function decline(User $reviewer, string $reason): void
    {
        $this->update([
            'status' => 'declined',
            'rejection_reason' => $reason,
            'reviewed_by' => $reviewer->id,
            'reviewed_at' => now(),
        ]);
    }

    public function accept(User $reviewer): void
    {
        $this->update([
            'status' => 'accepted',
            'reviewed_by' => $reviewer->id,
            'reviewed_at' => now(),
        ]);
    }

    public function reject(User $reviewer, ?string $reason = null): void
    {
        $this->update([
            'status' => 'rejected',
            'rejection_reason' => $reason,
            'reviewed_by' => $reviewer->id,
            'reviewed_at' => now(),
        ]);
    }
}
