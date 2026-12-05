<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default OTP Channel
    |--------------------------------------------------------------------------
    |
    | Used when an estate has not set its own preferred channel. WhatsApp is
    | the recommended default for estate apps to keep SMS costs optional.
    |
    */

    'default_channel' => env('OTP_DEFAULT_CHANNEL', 'whatsapp'),

    'length' => (int) env('OTP_LENGTH', 6),

    'ttl_minutes' => (int) env('OTP_TTL_MINUTES', 10),

    'from' => env('OTP_FROM', 'SecurePass'),

    /*
    |--------------------------------------------------------------------------
    | Default Country Code
    |--------------------------------------------------------------------------
    |
    | Used when a visitor phone is saved or shared without an international
    | prefix (e.g. 0803... → 234803...). WhatsApp deep links require this.
    |
    */

    'default_country_code' => env('OTP_DEFAULT_COUNTRY_CODE', '234'),

    /*
    |--------------------------------------------------------------------------
    | Drivers
    |--------------------------------------------------------------------------
    |
    | Each channel maps to a provider implementation. Swap drivers later without
    | changing the visitor-pass workflow (Termii, Twilio, Meta Cloud API, etc).
    |
    */

    'drivers' => [
        'log' => [
            'driver' => 'log',
            'channel' => env('OTP_LOG_CHANNEL', 'stack'),
        ],

        'whatsapp' => [
            'driver' => env('OTP_WHATSAPP_DRIVER', 'log'),
            'token' => env('OTP_WHATSAPP_TOKEN'),
            'phone_number_id' => env('OTP_WHATSAPP_PHONE_NUMBER_ID'),
            'template_name' => env('OTP_WHATSAPP_TEMPLATE', 'secure_pass_otp'),
            'template_language' => env('OTP_WHATSAPP_TEMPLATE_LANG', 'en'),
            'endpoint' => env('OTP_WHATSAPP_ENDPOINT', 'https://graph.facebook.com/v19.0'),
        ],

        'sms' => [
            'driver' => env('OTP_SMS_DRIVER', 'log'),
            'api_key' => env('OTP_SMS_API_KEY', env('TERMII_API_KEY')),
            'api_secret' => env('OTP_SMS_API_SECRET'),
            'sender_id' => env('OTP_SMS_SENDER_ID', env('TERMII_SENDER_ID', env('OTP_FROM', 'SecurePass'))),
            'endpoint' => env('OTP_SMS_ENDPOINT'),
        ],

        'whatsapp_share' => [
            'driver' => 'whatsapp_share',
        ],
    ],

];
