<?php

namespace App\Otp;

use App\Enums\OtpChannel;
use App\Models\Estate;
use App\Models\VisitorPass;

class OtpMessage
{
    public function __construct(
        public readonly Estate $estate,
        public readonly string $recipient,
        public readonly string $code,
        public readonly OtpChannel $channel,
        public readonly ?VisitorPass $visitorPass = null,
        public readonly ?string $hostName = null,
    ) {}

    public function body(): string
    {
        $estateName = $this->estate->name;
        $visitor = $this->visitorPass?->visitor_name ?? 'Visitor';

        return "Secure Pass OTP for {$visitor} at {$estateName}: {$this->code}. Valid for "
            .config('otp.ttl_minutes', 10)
            .' minutes.';
    }

    public function whatsappShareText(): string
    {
        $host = $this->hostName ?? 'your host';

        return "Hi, {$host} invited you to {$this->estate->name}. Your Gate Pass is {$this->code}. Show this at the gate.";
    }
}
