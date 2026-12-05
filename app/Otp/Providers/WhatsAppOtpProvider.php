<?php

namespace App\Otp\Providers;

use App\Contracts\OtpProvider;
use App\Enums\OtpChannel;
use App\Otp\OtpMessage;
use App\Otp\OtpSendResult;
use App\Support\PhoneNumber;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class WhatsAppOtpProvider implements OtpProvider
{
    public function __construct(
        private readonly array $config = [],
    ) {}

    public function channel(): OtpChannel
    {
        return OtpChannel::WhatsApp;
    }

    public function send(OtpMessage $message): OtpSendResult
    {
        $token = $this->config['token'] ?? null;
        $phoneNumberId = $this->config['phone_number_id'] ?? null;

        if (blank($token) || blank($phoneNumberId)) {
            return app(LogOtpProvider::class, [
                'channel' => OtpChannel::WhatsApp,
            ])->send($message);
        }

        $endpoint = rtrim((string) ($this->config['endpoint'] ?? 'https://graph.facebook.com/v19.0'), '/')
            .'/'.$phoneNumberId.'/messages';

        $payload = [
            'messaging_product' => 'whatsapp',
            'to' => PhoneNumber::forWhatsApp($message->recipient),
            'type' => 'template',
            'template' => [
                'name' => $this->config['template_name'] ?? 'secure_pass_otp',
                'language' => [
                    'code' => $this->config['template_language'] ?? 'en',
                ],
                'components' => [
                    [
                        'type' => 'body',
                        'parameters' => [
                            ['type' => 'text', 'text' => $message->code],
                            ['type' => 'text', 'text' => $message->estate->name],
                        ],
                    ],
                ],
            ],
        ];

        $response = Http::withToken($token)
            ->acceptJson()
            ->post($endpoint, $payload);

        if ($response->failed()) {
            return OtpSendResult::failed(
                $response->json('error.message') ?? 'WhatsApp provider request failed.',
                ['response' => $response->json()],
            );
        }

        return OtpSendResult::sent(
            $response->json('messages.0.id') ?? (string) Str::uuid(),
            ['driver' => 'whatsapp_cloud', 'response' => $response->json()],
        );
    }
}
