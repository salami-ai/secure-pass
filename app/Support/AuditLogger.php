<?php

namespace App\Support;

use App\Models\AuditLog;
use App\Models\Estate;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class AuditLogger
{
    private const REDACTED_KEYS = [
        'password',
        'password_confirmation',
        'current_password',
        'remember_token',
        'token',
        '_token',
        'paystack_secret_key',
        'paystack_public_key',
    ];

    /**
     * @param  array<string, mixed>  $changes
     */
    public function record(
        ?User $actor,
        string $action,
        string $summary,
        int|string|null $estateId = null,
        ?Model $subject = null,
        array $changes = [],
        ?string $actorName = null,
    ): AuditLog {
        $estateId = $estateId !== null && $estateId !== '' ? (int) $estateId : null;
        $changes = $this->scrub($changes);

        return AuditLog::query()->create([
            'estate_id' => $estateId,
            'estate_name' => $estateId
                ? Estate::query()->whereKey($estateId)->value('name')
                : null,
            'actor_id' => $actor?->id,
            'actor_name' => $actorName ?: $actor?->name,
            'action' => $action,
            'subject_type' => $subject ? $subject::class : null,
            'subject_id' => $subject?->getKey(),
            'summary' => str($summary)->limit(500, '')->toString(),
            'details' => $changes === [] ? null : $changes,
        ]);
    }

    /**
     * Field names and before/after values for a pending update.
     * Secret fields are recorded only as "updated", never with their values.
     *
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    public function diff(Model $model, array $attributes): array
    {
        $changes = [];
        $redacted = [];

        foreach ($attributes as $key => $value) {
            if (! is_string($key)) {
                continue;
            }

            if ($this->isRedacted($key)) {
                if (filled($value)) {
                    $redacted[] = $key;
                }

                continue;
            }

            $before = $model->getAttribute($key);

            if ($this->same($before, $value)) {
                continue;
            }

            $changes[$key] = [
                'from' => $this->plain($before),
                'to' => $this->plain($value),
            ];
        }

        if ($redacted !== []) {
            $changes['_redacted'] = array_values(array_unique($redacted));
        }

        return $changes;
    }

    /**
     * @param  array<string, mixed>  $changes
     * @return array<string, mixed>
     */
    private function scrub(array $changes): array
    {
        $safe = [];
        $redacted = [];

        foreach ($changes as $key => $value) {
            if (! is_string($key)) {
                continue;
            }

            if ($key === '_redacted') {
                foreach ((array) $value as $name) {
                    if (is_string($name) && $name !== '') {
                        $redacted[] = $name;
                    }
                }

                continue;
            }

            if ($this->isRedacted($key) || ! is_array($value)) {
                if ($this->isRedacted($key)) {
                    $redacted[] = $key;
                }

                continue;
            }

            $safe[$key] = [
                'from' => $this->plain($value['from'] ?? null),
                'to' => $this->plain($value['to'] ?? null),
            ];
        }

        if ($redacted !== []) {
            $safe['_redacted'] = array_values(array_unique($redacted));
        }

        return $safe;
    }

    private function isRedacted(string $key): bool
    {
        return in_array(strtolower($key), self::REDACTED_KEYS, true);
    }

    private function same(mixed $before, mixed $after): bool
    {
        return $this->plain($before) === $this->plain($after);
    }

    private function plain(mixed $value): ?string
    {
        if ($value instanceof \DateTimeInterface) {
            return Carbon::instance($value)->format('Y-m-d H:i:s');
        }

        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        if ($value === null) {
            return null;
        }

        if (is_array($value)) {
            return str(json_encode($value) ?: '')->limit(180, '')->toString();
        }

        $text = trim((string) $value);

        if ($text === '') {
            return null;
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}([ T]\d{2}:\d{2}(:\d{2})?)?$/', $text) === 1) {
            try {
                return Carbon::parse($text)->format('Y-m-d H:i:s');
            } catch (\Throwable) {
                return str($text)->limit(180, '')->toString();
            }
        }

        return str($text)->limit(180, '')->toString();
    }
}
