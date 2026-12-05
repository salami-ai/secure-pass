<?php

namespace Tests\Feature;

use App\Enums\OtpChannel;
use App\Models\AccessEvent;
use App\Models\OtpVerification;
use App\Models\User;
use App\Models\VisitorPass;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ResidentWhatsAppShareTest extends TestCase
{
    use RefreshDatabase;

    public function test_resident_can_view_passes_and_share_via_whatsapp(): void
    {
        $this->seed();

        $resident = User::query()->where('email', 'ada@oakviewsecurepass.app')->firstOrFail();
        $pass = VisitorPass::query()
            ->where('visitor_name', 'Delivery Rider')
            ->firstOrFail();

        $this->actingAs($resident)
            ->get(route('resident.passes.index'))
            ->assertOk()
            ->assertSee('Ada Nwosu')
            ->assertSee('Delivery Rider');

        $this->actingAs($resident)
            ->get(route('resident.passes.show', $pass))
            ->assertOk()
            ->assertSee('Share pass on WhatsApp');

        $response = $this->actingAs($resident)
            ->post(route('resident.passes.share-whatsapp', $pass));

        $verification = OtpVerification::query()
            ->where('visitor_pass_id', $pass->id)
            ->where('channel', OtpChannel::WhatsAppShare->value)
            ->latest('id')
            ->first();

        $this->assertNotNull($verification);
        $this->assertSame('pending_share', $verification->status);
        $this->assertNotEmpty($verification->provider_meta['share_url'] ?? null);
        $this->assertStringContainsString('wa.me/2348090002234', $verification->provider_meta['share_url']);

        $response->assertRedirect($verification->provider_meta['share_url']);

        $this->assertTrue(
            AccessEvent::query()
                ->where('visitor_pass_id', $pass->id)
                ->where('event_type', 'whatsapp_share_prepared')
                ->exists()
        );
    }

    public function test_whatsapp_share_prefixes_local_visitor_numbers(): void
    {
        $this->seed();

        $resident = User::query()->where('email', 'ada@oakviewsecurepass.app')->firstOrFail();
        $pass = VisitorPass::query()
            ->where('visitor_name', 'Delivery Rider')
            ->firstOrFail();

        $pass->update(['visitor_phone' => '0809 555 1212']);

        $response = $this->actingAs($resident)
            ->post(route('resident.passes.share-whatsapp', $pass));

        $verification = OtpVerification::query()
            ->where('visitor_pass_id', $pass->id)
            ->where('channel', OtpChannel::WhatsAppShare->value)
            ->latest('id')
            ->firstOrFail();

        $this->assertStringContainsString('wa.me/2348095551212', $verification->provider_meta['share_url']);
        $response->assertRedirect($verification->provider_meta['share_url']);
    }

    public function test_checked_in_pass_cannot_be_shared_on_whatsapp(): void
    {
        $this->seed();

        $resident = User::query()->where('email', 'ada@oakviewsecurepass.app')->firstOrFail();
        $pass = VisitorPass::query()
            ->where('visitor_name', 'Kemi Balogun')
            ->firstOrFail();

        $this->actingAs($resident)
            ->get(route('resident.passes.show', $pass))
            ->assertOk()
            ->assertDontSee('Share pass on WhatsApp')
            ->assertSee('no longer available');

        $this->actingAs($resident)
            ->post(route('resident.passes.share-whatsapp', $pass))
            ->assertStatus(422);
    }
}
