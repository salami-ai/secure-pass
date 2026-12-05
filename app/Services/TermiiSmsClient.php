<?php

namespace App\Services;

use App\Otp\OtpSendResult;
use App\Support\PhoneNumber;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class TermiiSmsClient
{
    public const BULK_CHUNK_SIZE = 100;

    public function isConfigured(): bool
    {
        return filled($this->apiKey());
    }

    public function send(string $to, string $sms, ?string $channel = null): OtpSendResult
    {
        $recipient = PhoneNumber::forWhatsApp($to);

        if ($recipient === '') {
            return OtpSendResult::failed('Recipient phone number is missing.');
        }

        return $this->post('/api/sms/send', [
            'to' => $recipient,
            'from' => $this->senderId(),
            'sms' => $sms,
            'type' => 'plain',
            'channel' => $channel ?: $this->otpChannel(),
            'api_key' => $this->apiKey(),
        ]);
    }

    /**
     * @param  list<string>  $recipients
     */
    public function sendBulk(array $recipients, string $sms, ?string $channel = null): OtpSendResult
    {
        $numbers = collect($recipients)
            ->map(fn (string $to) => PhoneNumber::forWhatsApp($to))
            ->filter()
            ->unique()
            ->values()
            ->all();

        if ($numbers === []) {
            return OtpSendResult::failed('No valid recipient phone numbers.');
        }

        $last = OtpSendResult::failed('SMS was not sent.');

        foreach (array_chunk($numbers, self::BULK_CHUNK_SIZE) as $chunk) {
            $last = count($chunk) === 1
                ? $this->send($chunk[0], $sms, $channel ?: $this->bulkChannel())
                : $this->post('/api/sms/send/bulk', [
                    'to' => $chunk,
                    'from' => $this->senderId(),
                    'sms' => $sms,
                    'type' => 'plain',
                    'channel' => $channel ?: $this->bulkChannel(),
                    'api_key' => $this->apiKey(),
                ]);

            if (! $last->success) {
                return $last;
            }
        }

        return $last;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function post(string $path, array $payload): OtpSendResult
    {
        if (! $this->isConfigured()) {
            return OtpSendResult::failed('Termii is not configured.');
        }

        try {
            $response = Http::acceptJson()
                ->asJson()
                ->connectTimeout(10)
                ->timeout(30)
                ->post($this->baseUrl().$path, $payload);
        } catch (ConnectionException $exception) {
            Log::warning('Termii SMS connection failed', ['error' => $exception->getMessage()]);

            return OtpSendResult::failed('Could not reach Termii. Check the network and try again.');
        }

        $data = $response->json() ?? [];
        $code = strtolower((string) ($data['code'] ?? ''));
        $messageId = $data['message_id'] ?? $data['message_id_str'] ?? null;
        $ok = $response->successful() && ($code === 'ok' || filled($messageId));

        if (! $ok) {
            return OtpSendResult::failed(
                (string) ($data['message'] ?? $data['error'] ?? 'Termii SMS request failed.'),
                ['driver' => 'termii', 'response' => $data, 'status' => $response->status()],
            );
        }

        return OtpSendResult::sent(
            filled($messageId) ? (string) $messageId : (string) Str::uuid(),
            ['driver' => 'termii', 'response' => $data],
        );
    }

    private function apiKey(): string
    {
        return (string) (config('services.termii.api_key') ?: '');
    }

    private function baseUrl(): string
    {
        return rtrim((string) config('services.termii.base_url', 'https://api.ng.termii.com'), '/');
    }

    private function senderId(): string
    {
        $sender = (string) config('services.termii.sender_id', 'SecurePass');

        return Str::limit($sender, 11, '');
    }

    private function bulkChannel(): string
    {
        return (string) config('services.termii.channel', 'generic');
    }

    private function otpChannel(): string
    {
        return (string) config('services.termii.otp_channel', 'dnd');
    }
}
