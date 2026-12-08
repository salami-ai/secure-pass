<?php

namespace App\Support;

use App\Models\ElectionVoter;
use RuntimeException;

class ElectionReceiptCode
{
    public const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public static function issue(int $electionId): string
    {
        for ($attempt = 0; $attempt < 8; $attempt++) {
            $code = self::random();
            $taken = ElectionVoter::query()
                ->where('election_id', $electionId)
                ->where('receipt_code', $code)
                ->exists();

            if (! $taken) {
                return $code;
            }
        }

        throw new RuntimeException('Could not allocate a receipt code.');
    }

    public static function random(): string
    {
        $alphabet = self::ALPHABET;
        $last = strlen($alphabet) - 1;
        $code = '';

        for ($i = 0; $i < 12; $i++) {
            $code .= $alphabet[random_int(0, $last)];
        }

        return $code;
    }
}
