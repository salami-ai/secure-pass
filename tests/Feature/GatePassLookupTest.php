<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\VisitorPass;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GatePassLookupTest extends TestCase
{
    use RefreshDatabase;

    public function test_guard_can_lookup_pass_by_code(): void
    {
        $this->seed();

        $guard = User::query()->where('email', 'gate@oakviewsecurepass.app')->firstOrFail();
        $pass = VisitorPass::query()
            ->where('visitor_name', 'Delivery Rider')
            ->firstOrFail();

        $this->actingAs($guard)
            ->post(route('app.gate.lookup'), ['otp_code' => $pass->otp_code])
            ->assertOk()
            ->assertSee('Delivery Rider')
            ->assertSee($pass->otp_code)
            ->assertSee('Check in')
            ->assertDontSee($pass->visitor_phone)
            ->assertDontSee('Phone:');
    }

    public function test_guard_cannot_lookup_pass_from_another_estate(): void
    {
        $this->seed();

        $guard = User::query()->where('email', 'gate@oakviewsecurepass.app')->firstOrFail();
        $otherPass = VisitorPass::query()
            ->where('visitor_name', 'Ngozi Peters')
            ->firstOrFail();

        $this->actingAs($guard)
            ->post(route('app.gate.lookup'), ['otp_code' => $otherPass->otp_code])
            ->assertOk()
            ->assertSee('No pass found')
            ->assertDontSee('Ngozi Peters');
    }

    public function test_checked_out_pass_cannot_be_checked_in_again(): void
    {
        $this->seed();

        $guard = User::query()->where('email', 'gate@oakviewsecurepass.app')->firstOrFail();
        $pass = VisitorPass::query()
            ->where('visitor_name', 'Delivery Rider')
            ->firstOrFail();

        $this->actingAs($guard)
            ->post(route('app.passes.check-in', $pass))
            ->assertRedirect();

        $this->actingAs($guard)
            ->post(route('app.passes.check-out', $pass))
            ->assertRedirect();

        $this->actingAs($guard)
            ->post(route('app.passes.check-in', $pass))
            ->assertStatus(422);

        $this->assertDatabaseHas('visitor_passes', [
            'id' => $pass->id,
            'status' => 'checked_out',
        ]);
    }

    public function test_already_checked_in_pass_cannot_be_checked_in_again(): void
    {
        $this->seed();

        $guard = User::query()->where('email', 'gate@oakviewsecurepass.app')->firstOrFail();
        $pass = VisitorPass::query()
            ->where('visitor_name', 'Kemi Balogun')
            ->firstOrFail();

        $this->assertSame('checked_in', $pass->status);

        $this->actingAs($guard)
            ->post(route('app.passes.check-in', $pass))
            ->assertStatus(422);
    }

    public function test_new_passes_receive_a_pass_code_automatically(): void
    {
        $this->seed();

        $host = User::query()->where('email', 'ada@oakviewsecurepass.app')->firstOrFail();
        $scheduledFor = now()->addHour()->seconds(0);

        $this->actingAs($host)
            ->post(route('app.passes.store'), [
                'visitor_name' => 'Auto Code Guest',
                'visitor_phone' => '08091234567',
                'visit_purpose' => 'Visit',
                'entry_method' => 'walk_in',
                'status' => 'approved',
                'scheduled_for' => $scheduledFor->format('Y-m-d H:i:s'),
            ])
            ->assertRedirect();

        $pass = VisitorPass::query()->where('visitor_name', 'Auto Code Guest')->firstOrFail();

        $this->assertNotNull($pass->otp_code);
        $this->assertMatchesRegularExpression('/^\d{6}$/', $pass->otp_code);
        $this->assertSame(
            $scheduledFor->copy()->addHours(2)->toDateTimeString(),
            $pass->expires_at->toDateTimeString()
        );
    }
}
