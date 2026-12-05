<?php

namespace App\Support;

use Carbon\CarbonInterface;
use InvalidArgumentException;

class BillingPlans
{
    public static function trialDays(): int
    {
        return max(1, (int) config('billing.trial_days', 7));
    }

    public static function currency(): string
    {
        return strtoupper((string) config('billing.currency', 'NGN'));
    }

    public static function annualDiscountPercent(): int
    {
        return max(0, min(100, (int) config('billing.annual_discount_percent', 10)));
    }

    /**
     * @return array{label: string, amount: int|null, interval: string}
     */
    public static function plan(string $plan): array
    {
        $plans = config('billing.plans', []);

        if (! isset($plans[$plan])) {
            throw new InvalidArgumentException("Unknown billing plan [{$plan}].");
        }

        return $plans[$plan];
    }

    public static function amountInKobo(string $plan, string $interval = 'month'): ?int
    {
        $amount = self::plan($plan)['amount'] ?? null;

        if ($amount === null) {
            return null;
        }

        $monthly = (int) $amount;

        if (self::normalizeInterval($interval) === 'year') {
            return intdiv($monthly * 12 * (100 - self::annualDiscountPercent()), 100);
        }

        return $monthly;
    }

    public static function isSelfServe(string $plan): bool
    {
        return self::amountInKobo($plan) !== null;
    }

    public static function normalizeInterval(string $interval): string
    {
        return $interval === 'year' ? 'year' : 'month';
    }

    public static function periodLabel(string $interval): string
    {
        return self::normalizeInterval($interval) === 'year' ? '/year' : '/month';
    }

    public static function intervalLabel(string $interval): string
    {
        return self::normalizeInterval($interval) === 'year' ? 'Annual' : 'Monthly';
    }

    public static function renewsAt(string $interval, ?CarbonInterface $from = null): CarbonInterface
    {
        $from ??= now();

        return self::normalizeInterval($interval) === 'year'
            ? $from->copy()->addYear()
            : $from->copy()->addMonth();
    }

    public static function formatAmount(?int $amountInKobo, ?string $currency = null): string
    {
        if ($amountInKobo === null) {
            return 'Custom';
        }

        $currency ??= self::currency();
        $major = $amountInKobo / 100;

        if (strtoupper($currency) === 'NGN') {
            return '₦'.number_format($major, 0);
        }

        return strtoupper($currency).' '.number_format($major, 2);
    }
}
