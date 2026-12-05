<?php

namespace App\Otp\Providers;

use App\Contracts\OtpProvider;
use App\Enums\OtpChannel;
use App\Otp\OtpMessage;
use App\Otp\OtpSendResult;
use App\Services\SmsSender;

class SmsOtpProvider implements OtpProvider
{
    public function __construct(
        private readonly array $config = [],
    ) {}

    public function channel(): OtpChannel
    {
        return OtpChannel::Sms;
    }

    public function send(OtpMessage $message): OtpSendResult
    {
        return app(SmsSender::class)->send($message->recipient, $message->body());
    }
}
