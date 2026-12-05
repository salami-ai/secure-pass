<?php

namespace App\Otp;

use App\Contracts\OtpProvider;
use App\Enums\OtpChannel;
use App\Otp\Providers\LogOtpProvider;
use App\Otp\Providers\SmsOtpProvider;
use App\Otp\Providers\WhatsAppOtpProvider;
use App\Otp\Providers\WhatsAppShareOtpProvider;
use InvalidArgumentException;

class OtpManager
{
    public function driver(OtpChannel|string $channel): OtpProvider
    {
        $channel = $channel instanceof OtpChannel
            ? $channel
            : OtpChannel::from($channel);

        $config = config('otp.drivers.'.$channel->value, []);
        $driver = $config['driver'] ?? $channel->value;

        return match ($driver) {
            'log' => new LogOtpProvider($channel, $config['channel'] ?? null),
            'whatsapp', 'whatsapp_cloud' => new WhatsAppOtpProvider($config),
            'sms', 'sms_http' => new SmsOtpProvider($config),
            'whatsapp_share' => new WhatsAppShareOtpProvider,
            default => throw new InvalidArgumentException("Unsupported OTP driver [{$driver}]."),
        };
    }
}
