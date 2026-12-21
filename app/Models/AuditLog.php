<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class AuditLog extends Model
{
    protected $fillable = [
        'estate_id',
        'estate_name',
        'actor_id',
        'actor_name',
        'action',
        'subject_type',
        'subject_id',
        'summary',
        'details',
    ];

    protected function casts(): array
    {
        return [
            'details' => 'array',
        ];
    }

    public function estate(): BelongsTo
    {
        return $this->belongsTo(Estate::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    public function estateLabel(): string
    {
        return $this->estate?->name ?? $this->estate_name ?? '—';
    }

    public function actorLabel(): string
    {
        return $this->actor_name ?: ($this->actor?->name ?? '—');
    }

    public function changeSummary(): string
    {
        $parts = [];

        foreach ($this->details ?? [] as $field => $change) {
            if ($field === '_redacted') {
                foreach ((array) $change as $name) {
                    $parts[] = $this->fieldLabel((string) $name).' updated';
                }

                continue;
            }

            if (! is_array($change)) {
                continue;
            }

            $label = $this->fieldLabel((string) $field);
            $from = $this->clip($change['from'] ?? '');
            $to = $this->clip($change['to'] ?? '');
            $parts[] = $from === '' ? $label.' set to '.$to : $label.': '.$from.' → '.$to;
        }

        return implode('; ', $parts);
    }

    private function fieldLabel(string $field): string
    {
        return str($field)->replace('_', ' ')->lower()->toString();
    }

    private function clip(mixed $value): string
    {
        $text = trim((string) $value);

        return strlen($text) > 80 ? substr($text, 0, 77).'...' : $text;
    }
}
