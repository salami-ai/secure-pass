<?php

namespace App\Support;

use App\Models\Election;

class ElectionBallotKey
{
    public static function normalize(string $email): string
    {
        return strtolower(trim($email));
    }

    public static function for(Election $election, string $email): string
    {
        return hash_hmac(
            'sha256',
            $election->id.'|'.self::normalize($email),
            (string) config('app.key')
        );
    }
}
