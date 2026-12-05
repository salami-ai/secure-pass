<?php

namespace Tests\Feature;

use App\Enums\OtpChannel;
use App\Exceptions\OtpChannelNotAllowedException;
use App\Models\Estate;
use App\Models\User;
use App\Models\VisitorPass;
use App\Services\OtpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class OtpServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_prefers_resident_whatsapp_channel(): void
    {
        [$estate, $host, $pass] = $this->makePassContext(
            estateDefaults: [
                'default_otp_channel' => 'sms',
                'whatsapp_enabled' => true,
                'sms_enabled' => true,
            ],
            hostDefaults: [
                'preferred_otp_channel' => 'whatsapp',
            ],
        );

        $verification = app(OtpService::class)->sendForVisitorPass($pass);

        $this->assertSame(OtpChannel::WhatsApp->value, $verification->channel);
        $this->assertSame('sent', $verification->status);
        $this->assertTrue(Hash::check($pass->fresh()->otp_code, $verification->code_hash));
    }

    public function test_it_blocks_sms_when_add_on_is_disabled_and_falls_back_to_whatsapp(): void
    {
        [$estate, $host, $pass] = $this->makePassContext(
            estateDefaults: [
                'default_otp_channel' => 'sms',
                'whatsapp_enabled' => true,
                'sms_enabled' => false,
                'sms_billing_status' => 'disabled',
            ],
            hostDefaults: [
                'preferred_otp_channel' => 'sms',
            ],
        );

        $verification = app(OtpService::class)->sendForVisitorPass($pass, OtpChannel::Sms);

        $this->assertSame(OtpChannel::WhatsApp->value, $verification->channel);
    }

    public function test_it_supports_resident_whatsapp_share_without_sms_cost(): void
    {
        [$estate, $host, $pass] = $this->makePassContext(
            estateDefaults: [
                'default_otp_channel' => 'whatsapp_share',
                'whatsapp_enabled' => false,
                'allow_resident_whatsapp_share' => true,
                'sms_enabled' => false,
            ],
            hostDefaults: [
                'preferred_otp_channel' => 'whatsapp_share',
            ],
        );

        $verification = app(OtpService::class)->sendForVisitorPass($pass);

        $this->assertSame(OtpChannel::WhatsAppShare->value, $verification->channel);
        $this->assertSame('pending_share', $verification->status);
        $this->assertArrayHasKey('share_url', $verification->provider_meta);
    }

    public function test_it_throws_when_no_delivery_channel_is_available(): void
    {
        $this->expectException(OtpChannelNotAllowedException::class);

        [$estate, $host, $pass] = $this->makePassContext(
            estateDefaults: [
                'default_otp_channel' => 'sms',
                'whatsapp_enabled' => false,
                'allow_resident_whatsapp_share' => false,
                'sms_enabled' => false,
            ],
        );

        app(OtpService::class)->sendForVisitorPass($pass, OtpChannel::Sms);
    }

    /**
     * @return array{0: Estate, 1: User, 2: VisitorPass}
     */
    private function makePassContext(array $estateDefaults = [], array $hostDefaults = []): array
    {
        $estate = Estate::create(array_merge([
            'name' => 'Demo Estate',
            'slug' => 'demo-estate-'.uniqid(),
            'city' => 'Lagos',
            'state' => 'Lagos',
            'contact_phone' => '+2348000000000',
            'contact_email' => 'demo@securepass.app',
            'subscription_plan' => 'growth',
            'subscription_status' => 'active',
            'max_units' => 100,
            'branding_color' => '#14b8a6',
            'default_otp_channel' => 'whatsapp',
            'whatsapp_enabled' => true,
            'allow_resident_whatsapp_share' => true,
            'sms_enabled' => false,
            'sms_billing_status' => 'disabled',
        ], $estateDefaults));

        $host = User::create(array_merge([
            'estate_id' => $estate->id,
            'name' => 'Resident Host',
            'email' => 'host-'.uniqid().'@securepass.app',
            'phone' => '+2348011111111',
            'unit_number' => 'B-01',
            'role' => 'resident',
            'preferred_otp_channel' => 'whatsapp',
            'password' => Hash::make('password'),
            'password_set_at' => now(),
        ], $hostDefaults));

        $pass = VisitorPass::create([
            'estate_id' => $estate->id,
            'host_user_id' => $host->id,
            'visitor_name' => 'Guest User',
            'visitor_phone' => '+2348099999999',
            'visit_purpose' => 'Visit',
            'entry_method' => 'walk_in',
            'status' => 'approved',
            'scheduled_for' => now()->addHour(),
            'expires_at' => now()->addHours(3),
        ]);

        return [$estate, $host, $pass];
    }
}
