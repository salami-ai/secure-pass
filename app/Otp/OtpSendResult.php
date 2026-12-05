<?php

namespace App\Otp;

class OtpSendResult
{
    public function __construct(
        public readonly bool $success,
        public readonly string $status,
        public readonly ?string $providerMessageId = null,
        public readonly ?string $error = null,
        public readonly array $meta = [],
    ) {}

    public static function sent(?string $providerMessageId = null, array $meta = []): self
    {
        return new self(
            success: true,
            status: 'sent',
            providerMessageId: $providerMessageId,
            meta: $meta,
        );
    }

    public static function pendingShare(array $meta = []): self
    {
        return new self(
            success: true,
            status: 'pending_share',
            meta: $meta,
        );
    }

    public static function failed(string $error, array $meta = []): self
    {
        return new self(
            success: false,
            status: 'failed',
            error: $error,
            meta: $meta,
        );
    }
}
