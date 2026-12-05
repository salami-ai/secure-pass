<?php

namespace App\Support;

class EstateAddons
{
    public const SMS = 'sms';

    public const BULK_SMS = 'bulk_sms';

    public const ELECTIONS = 'elections';

    public const SECURITY_FEES = 'security_fees';

    /**
     * @return array<string, array{label: string, flag: string, price: string, detail: string, monthly_amount: int|null}>
     */
    public static function all(): array
    {
        $addons = config('billing.addons', []);

        return is_array($addons) ? $addons : [];
    }

    /**
     * @return array<string, array{label: string, flag: string, price: string, detail: string, monthly_amount: int|null}>
     */
    public static function paidProductAddons(): array
    {
        return array_filter(
            self::all(),
            fn (array $addon, string $key) => $key !== self::SMS,
            ARRAY_FILTER_USE_BOTH
        );
    }

    public static function label(string $key): string
    {
        return self::all()[$key]['label'] ?? str($key)->headline()->toString();
    }

    public static function flag(string $key): string
    {
        return self::all()[$key]['flag'] ?? $key.'_enabled';
    }
}
