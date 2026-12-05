<?php

namespace App\Otp\Providers;

use App\Contracts\OtpProvider;
use App\Enums\OtpChannel;
use App\Otp\OtpMessage;
use App\Otp\OtpSendResult;
use App\Support\PhoneNumber;

class WhatsAppShareOtpProvider implements OtpProvider
{
    public function channel(): OtpChannel
    {
        return OtpChannel::WhatsAppShare;
    }

    public function send(OtpMessage $message): OtpSendResult
    {
        $text = rawurlencode($message->whatsappShareText());
        $phone = PhoneNumber::forWhatsApp($message->recipient);
        $shareUrl = "https://wa.me/{$phone}?text={$text}";

        return OtpSendResult::pendingShare([
            'driver' => 'whatsapp_share',
            'share_url' => $shareUrl,
            'share_text' => $message->whatsappShareText(),
            'normalized_phone' => $phone,
            'note' => 'Resident forwards this from their own WhatsApp. No SMS or Business API cost.',
        ]);
    }
}
