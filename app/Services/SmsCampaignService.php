<?php

namespace App\Services;

use App\Models\Estate;
use App\Models\SmsCampaign;
use App\Models\User;
use App\Otp\OtpSendResult;
use App\Support\PhoneNumber;
use Illuminate\Support\Collection;

class SmsCampaignService
{
    public function __construct(private readonly SmsSender $sms) {}

    public function send(SmsCampaign $campaign): SmsCampaign
    {
        $estate = $campaign->estate;
        $recipients = $this->recipients($estate, $campaign->audience);

        $campaign->update([
            'status' => 'sending',
            'recipient_count' => $recipients->count(),
        ]);

        $sent = 0;
        $failed = 0;
        $withPhones = $recipients->filter(fn (User $user) => PhoneNumber::toE164($user->phone ?: $user->whatsapp_number) !== '');
        $withoutPhones = $recipients->reject(fn (User $user) => PhoneNumber::toE164($user->phone ?: $user->whatsapp_number) !== '');

        foreach ($withoutPhones as $user) {
            $campaign->messages()->create([
                'user_id' => $user->id,
                'phone' => (string) ($user->phone ?? ''),
                'status' => 'failed',
                'error_message' => 'No phone number on file.',
            ]);
            $failed++;
        }

        $withPhones
            ->chunk(TermiiSmsClient::BULK_CHUNK_SIZE)
            ->each(function ($chunk) use ($campaign, &$sent, &$failed) {
                $phones = $chunk
                    ->map(fn (User $user) => PhoneNumber::toE164($user->phone ?: $user->whatsapp_number))
                    ->values()
                    ->all();

                $result = $this->sms->sendBulk($phones, $campaign->body);
                $this->recordChunk($campaign, $chunk, $result, $sent, $failed);
            });

        $campaign->update([
            'status' => 'sent',
            'sent_count' => $sent,
            'failed_count' => $failed,
            'sent_at' => now(),
        ]);

        return $campaign->fresh('messages');
    }

    /**
     * @param  Collection<int, User>  $chunk
     */
    private function recordChunk(SmsCampaign $campaign, $chunk, OtpSendResult $result, int &$sent, int &$failed): void
    {
        foreach ($chunk as $user) {
            $phone = PhoneNumber::toE164($user->phone ?: $user->whatsapp_number);

            $campaign->messages()->create([
                'user_id' => $user->id,
                'phone' => $phone,
                'status' => $result->success ? 'sent' : 'failed',
                'provider_message_id' => $result->providerMessageId,
                'error_message' => $result->error,
                'sent_at' => $result->success ? now() : null,
            ]);

            if ($result->success) {
                $sent++;
            } else {
                $failed++;
            }
        }
    }

    /**
     * @return Collection<int, User>
     */
    public function recipients(Estate $estate, string $audience = 'residents')
    {
        return User::query()
            ->where('estate_id', $estate->id)
            ->when(
                $audience === 'residents',
                fn ($query) => $query->where('role', 'resident'),
                fn ($query) => $query->whereIn('role', ['resident', 'estate_admin', 'guard'])
            )
            ->orderBy('name')
            ->get();
    }
}
