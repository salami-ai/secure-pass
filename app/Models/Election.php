<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Election extends Model
{
    protected $fillable = [
        'estate_id',
        'title',
        'description',
        'starts_at',
        'ends_at',
        'status',
        'public_vote_token',
        'public_vote_enabled',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'public_vote_enabled' => 'boolean',
        ];
    }

    public function estate(): BelongsTo
    {
        return $this->belongsTo(Estate::class);
    }

    public function positions(): HasMany
    {
        return $this->hasMany(ElectionPosition::class)->orderBy('sort_order')->orderBy('id');
    }

    public function votes(): HasMany
    {
        return $this->hasMany(ElectionVote::class);
    }

    public function voters(): HasMany
    {
        return $this->hasMany(ElectionVoter::class);
    }

    public function ballots(): HasMany
    {
        return $this->hasMany(ElectionBallot::class);
    }

    public function candidates(): HasManyThrough
    {
        return $this->hasManyThrough(ElectionCandidate::class, ElectionPosition::class);
    }

    public function usesEmailVoting(): bool
    {
        return filled($this->public_vote_token);
    }

    public function isDraft(): bool
    {
        return $this->status === 'draft';
    }

    public function isOpen(): bool
    {
        $this->closeIfElapsed();

        return $this->status === 'open'
            && $this->starts_at->lte(now())
            && $this->ends_at->isFuture();
    }

    public function isClosed(): bool
    {
        $this->closeIfElapsed();

        return $this->status === 'closed';
    }

    public function closeIfElapsed(): void
    {
        if ($this->status === 'open' && $this->ends_at->isPast()) {
            $this->forceFill(['status' => 'closed'])->save();
        }
    }

    public function openForVoting(): void
    {
        abort_unless($this->positions()->exists(), 422, 'Add at least one position before opening the election.');
        abort_unless(
            $this->positions()->whereHas('candidates')->count() === $this->positions()->count(),
            422,
            'Every position needs at least one candidate.'
        );

        $this->forceFill(['status' => 'open'])->save();
    }

    public function close(): void
    {
        $this->forceFill(['status' => 'closed'])->save();
    }
}
