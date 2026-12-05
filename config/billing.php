<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Trial
    |--------------------------------------------------------------------------
    |
    | Approved estates start on a short trial before payment is required.
    |
    */

    'trial_days' => (int) env('BILLING_TRIAL_DAYS', 7),

    'currency' => env('BILLING_CURRENCY', 'NGN'),

    'annual_discount_percent' => (int) env('BILLING_ANNUAL_DISCOUNT_PERCENT', 10),

    /*
    |--------------------------------------------------------------------------
    | Plan prices (amount in kobo for NGN)
    |--------------------------------------------------------------------------
    */

    'plans' => [
        'starter' => [
            'label' => 'Starter',
            'amount' => 2_500_000,
            'interval' => 'month',
        ],
        'growth' => [
            'label' => 'Growth',
            'amount' => 5_500_000,
            'interval' => 'month',
        ],
        'enterprise' => [
            'label' => 'Enterprise',
            'amount' => null,
            'interval' => 'month',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Paid add-ons
    |--------------------------------------------------------------------------
    |
    | Gate access stays on the core plan. These estate-ops modules are enabled
    | per workspace by Secure Pass and billed separately.
    |
    */

    'addons' => [
        'sms' => [
            'label' => 'SMS delivery',
            'flag' => 'sms_enabled',
            'price' => 'Usage-based',
            'detail' => 'OTP texts for guests without WhatsApp. Estates pay only for SMS volume used.',
            'monthly_amount' => null,
        ],
        'bulk_sms' => [
            'label' => 'Bulk SMS',
            'flag' => 'bulk_sms_enabled',
            'price' => '₦10,000/mo + usage',
            'detail' => 'Broadcast estate notices to residents from the admin workspace. Requires an SMS gateway.',
            'monthly_amount' => 1_000_000,
        ],
        'elections' => [
            'label' => 'EXCO election portal',
            'flag' => 'elections_enabled',
            'price' => '₦15,000/mo',
            'detail' => 'Run resident EXCO elections with positions, candidates, and one vote per resident.',
            'monthly_amount' => 1_500_000,
        ],
        'security_fees' => [
            'label' => 'Security fee management',
            'flag' => 'security_fees_enabled',
            'price' => '₦20,000/mo',
            'detail' => 'Issue monthly security levies, record cash/transfer payments, and optionally collect online via Paystack.',
            'monthly_amount' => 2_000_000,
        ],
    ],

    'paystack' => [
        'secret_key' => env('PAYSTACK_SECRET_KEY'),
        'public_key' => env('PAYSTACK_PUBLIC_KEY'),
        'base_url' => env('PAYSTACK_BASE_URL', 'https://api.paystack.co'),
    ],

];
