<?php

namespace App\Support;

class PhoneNumber
{
    /**
     * Digits-only number suitable for wa.me deep links (no + prefix).
     */
    public static function forWhatsApp(?string $phone, ?string $defaultCountryCode = null): string
    {
        $normalized = self::normalize($phone, $defaultCountryCode);

        return ltrim($normalized, '+');
    }

    /**
     * E.164-style number with leading +, e.g. +2348091234567.
     */
    public static function toE164(?string $phone, ?string $defaultCountryCode = null): string
    {
        $digits = self::forWhatsApp($phone, $defaultCountryCode);

        return $digits === '' ? '' : '+'.$digits;
    }

    /**
     * Normalize a phone number using the app default country code when missing.
     */
    public static function normalize(?string $phone, ?string $defaultCountryCode = null): string
    {
        $defaultCountryCode = preg_replace('/\D+/', '', (string) ($defaultCountryCode ?? config('otp.default_country_code', '234'))) ?: '234';
        $digits = preg_replace('/\D+/', '', (string) $phone) ?: '';

        if ($digits === '') {
            return '';
        }

        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        }

        if (str_starts_with($digits, $defaultCountryCode)) {
            return '+'.$digits;
        }

        // Local Nigeria formats: 0803xxxxxxx or 803xxxxxxx
        if (str_starts_with($digits, '0') && strlen($digits) === 11) {
            return '+'.$defaultCountryCode.substr($digits, 1);
        }

        if (strlen($digits) === 10 && preg_match('/^[789]/', $digits) === 1) {
            return '+'.$defaultCountryCode.$digits;
        }

        // Already international (other countries) — keep as dialed digits.
        if (strlen($digits) >= 11) {
            return '+'.$digits;
        }

        return '+'.$defaultCountryCode.ltrim($digits, '0');
    }
}
