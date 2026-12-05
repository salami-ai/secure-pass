<?php

namespace Tests\Feature;

use App\Models\SmsCampaign;
use App\Models\User;
use App\Services\SmsSender;
use App\Services\TermiiSmsClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TermiiSmsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.termii.api_key' => 'termii-test-key',
            'services.termii.base_url' => 'https://api.ng.termii.com',
            'services.termii.sender_id' => 'SecurePass',
            'services.termii.channel' => 'generic',
            'services.termii.otp_channel' => 'dnd',
        ]);
    }

    public function test_termii_sends_a_single_sms(): void
    {
        Http::fake([
            'https://api.ng.termii.com/api/sms/send' => Http::response([
                'code' => 'ok',
                'message_id' => 'msg-single-1',
                'message' => 'Successfully Sent',
            ], 200),
        ]);

        $result = app(SmsSender::class)->send('+2348091234567', 'Gate OTP 482191');

        $this->assertTrue($result->success);
        $this->assertSame('msg-single-1', $result->providerMessageId);

        Http::assertSent(function ($request) {
            return $request->url() === 'https://api.ng.termii.com/api/sms/send'
                && $request['api_key'] === 'termii-test-key'
                && $request['to'] === '2348091234567'
                && $request['from'] === 'SecurePass'
                && $request['channel'] === 'dnd'
                && $request['sms'] === 'Gate OTP 482191';
        });
    }

    public function test_estate_admin_bulk_sms_uses_termii_bulk_endpoint(): void
    {
        $this->seed();

        Http::fake([
            'https://api.ng.termii.com/api/sms/send/bulk' => Http::response([
                'code' => 'ok',
                'message_id' => 'msg-bulk-9',
                'message' => 'Successfully Sent',
            ], 200),
        ]);

        $admin = User::query()->where('email', 'ops@oakviewsecurepass.app')->firstOrFail();

        $this->actingAs($admin)
            ->post(route('app.sms-campaigns.store'), [
                'title' => 'Water tanker',
                'body' => 'Water tanker arrives at 3pm.',
                'audience' => 'residents',
            ])
            ->assertRedirect();

        $campaign = SmsCampaign::query()->where('title', 'Water tanker')->firstOrFail();
        $this->assertSame('sent', $campaign->status);
        $this->assertSame(2, $campaign->sent_count);
        $this->assertSame(0, $campaign->failed_count);
        $this->assertTrue($campaign->messages()->where('provider_message_id', 'msg-bulk-9')->exists());

        Http::assertSent(function ($request) {
            return str_ends_with($request->url(), '/api/sms/send/bulk')
                && $request['api_key'] === 'termii-test-key'
                && $request['channel'] === 'generic'
                && $request['sms'] === 'Water tanker arrives at 3pm.'
                && is_array($request['to'])
                && count($request['to']) === 2;
        });
    }

    public function test_termii_bulk_chunks_at_one_hundred_recipients(): void
    {
        Http::fake([
            'https://api.ng.termii.com/api/sms/send/bulk' => Http::response([
                'code' => 'ok',
                'message_id' => 'msg-chunk-bulk',
                'message' => 'Successfully Sent',
            ], 200),
            'https://api.ng.termii.com/api/sms/send' => Http::response([
                'code' => 'ok',
                'message_id' => 'msg-chunk-one',
                'message' => 'Successfully Sent',
            ], 200),
        ]);

        $numbers = [];
        for ($i = 0; $i < 101; $i++) {
            $numbers[] = '+234809'.str_pad((string) $i, 7, '0', STR_PAD_LEFT);
        }

        $result = app(TermiiSmsClient::class)->sendBulk($numbers, 'Notice');
        $this->assertTrue($result->success);
        Http::assertSentCount(2);
    }
}
