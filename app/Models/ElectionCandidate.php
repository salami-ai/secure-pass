<?php

namespace App\Models;

use App\Support\CandidatePhoto;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ElectionCandidate extends Model
{
    protected $fillable = [
        'election_position_id',
        'user_id',
        'name',
        'manifesto',
        'photo_path',
    ];

    protected static function booted(): void
    {
        static::deleting(function (ElectionCandidate $candidate): void {
            CandidatePhoto::delete($candidate->photo_path);
        });
    }

    public function position(): BelongsTo
    {
        return $this->belongsTo(ElectionPosition::class, 'election_position_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function votes(): HasMany
    {
        return $this->hasMany(ElectionVote::class);
    }

    public function ballots(): HasMany
    {
        return $this->hasMany(ElectionBallot::class);
    }

    public function initials(): string
    {
        $parts = preg_split('/\s+/u', trim((string) $this->name)) ?: [];
        $letters = '';

        foreach (array_slice(array_values(array_filter($parts, fn ($part) => $part !== '')), 0, 2) as $part) {
            $letters .= mb_strtoupper(mb_substr($part, 0, 1));
        }

        return $letters !== '' ? $letters : '?';
    }

    public function photoUrl(): ?string
    {
        $full = CandidatePhoto::absolutePath($this->photo_path);

        if ($full === null || ! is_file($full)) {
            return null;
        }

        return route('elections.candidate-photo', [
            'file' => basename((string) $this->photo_path),
        ]);
    }
}
