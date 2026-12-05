<?php

namespace App\Enums;

enum OtpChannel: string
{
    case WhatsApp = 'whatsapp';
    case WhatsAppShare = 'whatsapp_share';
    case Sms = 'sms';
    case Log = 'log';

    public function label(): string
    {
        return match ($this) {
            self::WhatsApp => 'WhatsApp Business',
            self::WhatsAppShare => 'Resident WhatsApp share',
            self::Sms => 'SMS',
            self::Log => 'Local log',
        };
    }

    public function isBillableSms(): bool
    {
        return $this === self::Sms;
    }
}
