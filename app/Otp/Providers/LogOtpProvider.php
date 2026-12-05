<?php

namespace App\Otp\Providers;

use App\Contracts\OtpProvider;
use App\Enums\OtpChannel;
use App\Otp\OtpMessage;
use App\Otp\OtpSendResult;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class LogOtpProvider implements OtpProvider
{
    public function __construct(
        private readonly OtpChannel $channel = OtpChannel::Log,
        private readonly ?string $logChannel = null,
    ) {}

    public function channel(): OtpChannel
    {
        return $this->channel;
    }

    public function send(OtpMessage $message): OtpSendResult
    {
        $messageId = (string) Str::uuid();

        Log::channel($this->logChannel ?: config('otp.drivers.log.channel', 'stack'))
            ->info('Secure Pass OTP dispatched', [
                'channel' => $message->channel->value,
                'estate' => $message->estate->slug,
                'recipient' => $message->recipient,
                'code' => $message->code,
                'provider_message_id' => $messageId,
                'body' => $message->body(),
            ]);

        return OtpSendResult::sent($messageId, [
            'driver' => 'log',
            'simulated_channel' => $message->channel->value,
        ]);
    }
}
