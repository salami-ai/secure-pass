<?php

namespace App\Services;

use App\Enums\OtpChannel;
use App\Exceptions\OtpChannelNotAllowedException;
use App\Models\Estate;
use App\Models\OtpVerification;
use App\Models\User;
use App\Models\VisitorPass;
use App\Otp\OtpManager;
use App\Otp\OtpMessage;
use App\Otp\OtpSendResult;
use App\Support\PhoneNumber;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class OtpService
{
    public function __construct(
        private readonly OtpManager $manager,
    ) {}

    public function resolveChannel(
        Estate $estate,
        ?User $host = null,
        ?OtpChannel $requested = null,
    ): OtpChannel {
        $channel = $requested
            ?? ($host?->preferred_otp_channel ? OtpChannel::from($host->preferred_otp_channel) : null)
            ?? OtpChannel::from($estate->default_otp_channel ?: config('otp.default_channel', 'whatsapp'));

        if ($channel === OtpChannel::WhatsAppShare && ! $estate->allow_resident_whatsapp_share) {
            if ($estate->whatsapp_enabled) {
                return OtpChannel::WhatsApp;
            }

            if ($estate->sms_enabled) {
                return OtpChannel::Sms;
            }

            throw new OtpChannelNotAllowedException(
                'Resident WhatsApp sharing is disabled for this estate.'
            );
        }

        if ($channel === OtpChannel::Sms && ! $estate->sms_enabled) {
            if ($estate->whatsapp_enabled) {
                return OtpChannel::WhatsApp;
            }

            if ($estate->allow_resident_whatsapp_share) {
                return OtpChannel::WhatsAppShare;
            }

            throw new OtpChannelNotAllowedException(
                'SMS is not enabled for this estate. Enable the SMS add-on or use WhatsApp.'
            );
        }

        if ($channel === OtpChannel::WhatsApp && ! $estate->whatsapp_enabled) {
            if ($estate->allow_resident_whatsapp_share) {
                return OtpChannel::WhatsAppShare;
            }

            if ($estate->sms_enabled) {
                return OtpChannel::Sms;
            }

            throw new OtpChannelNotAllowedException(
                'WhatsApp Business delivery is disabled for this estate.'
            );
        }

        return $channel;
    }

    public function sendForVisitorPass(
        VisitorPass $pass,
        ?OtpChannel $requestedChannel = null,
    ): OtpVerification {
        $pass->loadMissing(['estate', 'host']);

        $channel = $this->resolveChannel($pass->estate, $pass->host, $requestedChannel);
        $code = $this->generateCode();
        $recipient = PhoneNumber::toE164($pass->visitor_phone) ?: $pass->visitor_phone;

        $message = new OtpMessage(
            estate: $pass->estate,
            recipient: $recipient,
            code: $code,
            channel: $channel,
            visitorPass: $pass,
            hostName: $pass->host?->name,
        );

        $result = $this->manager->driver($channel)->send($message);

        $verification = OtpVerification::create([
            'estate_id' => $pass->estate_id,
            'visitor_pass_id' => $pass->id,
            'channel' => $channel->value,
            'provider' => $result->meta['driver'] ?? $channel->value,
            'recipient' => $recipient,
            'code_hash' => Hash::make($code),
            'code' => app()->environment('local', 'testing') ? $code : null,
            'status' => $result->status,
            'provider_message_id' => $result->providerMessageId,
            'provider_meta' => $result->meta,
            'error_message' => $result->error,
            'sent_at' => $result->status === 'sent' ? now() : null,
            'expires_at' => now()->addMinutes((int) config('otp.ttl_minutes', 10)),
        ]);

        $pass->forceFill([
            'otp_code' => $code,
            'preferred_otp_channel' => $channel->value,
        ])->save();

        return $verification;
    }

    public function prepareWhatsAppShare(VisitorPass $pass): OtpVerification
    {
        $pass->loadMissing(['estate', 'host']);

        if (! $pass->estate->allow_resident_whatsapp_share) {
            throw new OtpChannelNotAllowedException(
                'Resident WhatsApp sharing is disabled for this estate.'
            );
        }

        return $this->sendForVisitorPass($pass, OtpChannel::WhatsAppShare);
    }

    public function shareUrl(OtpVerification $verification): ?string
    {
        return $verification->provider_meta['share_url'] ?? null;
    }

    public function verify(OtpVerification $verification, string $code): bool
    {
        if ($verification->status === 'verified') {
            return true;
        }

        if ($verification->expires_at && $verification->expires_at->isPast()) {
            $verification->forceFill(['status' => 'expired'])->save();

            return false;
        }

        $matches = filled($verification->code_hash)
            ? Hash::check($code, $verification->code_hash)
            : hash_equals((string) $verification->code, $code);

        if (! $matches) {
            return false;
        }

        $verification->forceFill([
            'status' => 'verified',
            'verified_at' => now(),
        ])->save();

        return true;
    }

    public function sendResultMeta(OtpSendResult $result): array
    {
        return $result->meta;
    }

    private function generateCode(): string
    {
        $length = max(4, (int) config('otp.length', 6));

        return Str::padLeft((string) random_int(0, (10 ** $length) - 1), $length, '0');
    }
}
