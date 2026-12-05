<?php

namespace App\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

class EncryptedPaystackSecret implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        if ($this->isPlaintextSecret($value)) {
            return $value;
        }

        try {
            $decrypted = Crypt::decryptString($value);

            return $decrypted === '' ? null : $decrypted;
        } catch (DecryptException) {
            return null;
        }
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if (! filled($value)) {
            return null;
        }

        $secret = (string) $value;

        if (! $this->isPlaintextSecret($secret)) {
            return $secret;
        }

        return Crypt::encryptString($secret);
    }

    private function isPlaintextSecret(string $value): bool
    {
        return str_starts_with($value, 'sk_test_')
            || str_starts_with($value, 'sk_live_');
    }
}
