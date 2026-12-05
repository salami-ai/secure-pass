<?php

namespace App\Services;

use App\Otp\OtpSendResult;
use App\Support\PhoneNumber;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class SmsSender
{
    public function __construct(private readonly TermiiSmsClient $termii) {}

    public function isConfigured(): bool
    {
        return $this->termii->isConfigured() || filled(config('otp.drivers.sms.endpoint'));
    }

    public function send(string $to, string $body): OtpSendResult
    {
        $recipient = PhoneNumber::toE164($to);

        if ($recipient === '') {
            return OtpSendResult::failed('Recipient phone number is missing.');
        }

        if ($this->termii->isConfigured()) {
            return $this->termii->send($recipient, $body);
        }

        return $this->sendViaGenericHttpOrLog($recipient, $body);
    }

    /**
     * @param  list<string>  $recipients
     */
    public function sendBulk(array $recipients, string $body): OtpSendResult
    {
        $numbers = collect($recipients)
            ->map(fn (string $to) => PhoneNumber::toE164($to))
            ->filter()
            ->unique()
            ->values()
            ->all();

        if ($numbers === []) {
            return OtpSendResult::failed('No valid recipient phone numbers.');
        }

        if ($this->termii->isConfigured()) {
            return $this->termii->sendBulk($numbers, $body);
        }

        $last = OtpSendResult::failed('SMS was not sent.');
        foreach ($numbers as $number) {
            $last = $this->send($number, $body);
            if (! $last->success) {
                return $last;
            }
        }

        return $last;
    }

    private function sendViaGenericHttpOrLog(string $recipient, string $body): OtpSendResult
    {
        $config = config('otp.drivers.sms', []);
        $apiKey = $config['api_key'] ?? null;
        $endpoint = $config['endpoint'] ?? null;

        if (blank($apiKey) || blank($endpoint)) {
            $messageId = (string) Str::uuid();

            Log::channel($config['log_channel'] ?? config('otp.drivers.log.channel', 'stack'))
                ->info('Secure Pass SMS dispatched', [
                    'recipient' => $recipient,
                    'body' => $body,
                    'provider_message_id' => $messageId,
                    'driver' => 'log',
                ]);

            return OtpSendResult::sent($messageId, [
                'driver' => 'log',
                'simulated_channel' => 'sms',
            ]);
        }

        $payload = [
            'to' => PhoneNumber::forWhatsApp($recipient),
            'from' => $config['sender_id'] ?? config('otp.from'),
            'message' => $body,
        ];

        $request = Http::withToken($apiKey)->acceptJson();

        if (filled($config['api_secret'] ?? null)) {
            $request = Http::withBasicAuth((string) $apiKey, (string) $config['api_secret'])
                ->acceptJson();
        }

        $response = $request->post($endpoint, $payload);

        if ($response->failed()) {
            return OtpSendResult::failed(
                $response->json('message') ?? $response->json('error') ?? 'SMS provider request failed.',
                ['response' => $response->json()],
            );
        }

        return OtpSendResult::sent(
            $response->json('message_id')
                ?? $response->json('id')
                ?? (string) Str::uuid(),
            ['driver' => 'sms_http', 'response' => $response->json()],
        );
    }
}
