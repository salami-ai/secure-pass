<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\VisitorPass;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VisitorPassExpiryTest extends TestCase
{
    use RefreshDatabase;

    public function test_expired_pass_cannot_be_checked_in(): void
    {
        $this->seed();

        $guard = User::query()->where('email', 'gate@oakviewsecurepass.app')->firstOrFail();
        $host = User::query()->where('email', 'ada@oakviewsecurepass.app')->firstOrFail();

        $pass = VisitorPass::create([
            'estate_id' => $host->estate_id,
            'host_user_id' => $host->id,
            'visitor_name' => 'Expired Guest',
            'visitor_phone' => '+2348090009999',
            'visit_purpose' => 'Visit',
            'entry_method' => 'walk_in',
            'status' => 'approved',
            'scheduled_for' => now()->subHours(3),
            'expires_at' => now()->subHour(),
        ]);

        $this->actingAs($guard)
            ->post(route('app.passes.check-in', $pass))
            ->assertStatus(422);

        $this->assertDatabaseHas('visitor_passes', [
            'id' => $pass->id,
            'status' => 'expired',
        ]);
    }

    public function test_late_arrival_within_window_can_still_be_checked_in(): void
    {
        $this->seed();

        $guard = User::query()->where('email', 'gate@oakviewsecurepass.app')->firstOrFail();
        $host = User::query()->where('email', 'ada@oakviewsecurepass.app')->firstOrFail();

        $pass = VisitorPass::create([
            'estate_id' => $host->estate_id,
            'host_user_id' => $host->id,
            'visitor_name' => 'Late Guest',
            'visitor_phone' => '+2348090008888',
            'visit_purpose' => 'Visit',
            'entry_method' => 'walk_in',
            'status' => 'approved',
            'scheduled_for' => now()->subMinutes(30),
            'expires_at' => now()->addHour(),
        ]);

        $this->assertTrue($pass->isLateArrival());

        $this->actingAs($guard)
            ->post(route('app.passes.check-in', $pass))
            ->assertRedirect();

        $this->assertDatabaseHas('visitor_passes', [
            'id' => $pass->id,
            'status' => 'checked_in',
        ]);
    }

    public function test_expire_command_marks_overdue_passes(): void
    {
        $this->seed();

        $host = User::query()->where('email', 'ada@oakviewsecurepass.app')->firstOrFail();

        $pass = VisitorPass::create([
            'estate_id' => $host->estate_id,
            'host_user_id' => $host->id,
            'visitor_name' => 'Overdue Guest',
            'visitor_phone' => '+2348090007777',
            'visit_purpose' => 'Visit',
            'entry_method' => 'walk_in',
            'status' => 'approved',
            'scheduled_for' => now()->subHours(3),
            'expires_at' => now()->subMinutes(5),
        ]);

        $this->artisan('passes:expire')
            ->assertSuccessful();

        $this->assertDatabaseHas('visitor_passes', [
            'id' => $pass->id,
            'status' => 'expired',
        ]);
    }

    public function test_gate_lookup_shows_expired_message_for_overdue_pass(): void
    {
        $this->seed();

        $guard = User::query()->where('email', 'gate@oakviewsecurepass.app')->firstOrFail();
        $host = User::query()->where('email', 'ada@oakviewsecurepass.app')->firstOrFail();

        $pass = VisitorPass::create([
            'estate_id' => $host->estate_id,
            'host_user_id' => $host->id,
            'visitor_name' => 'Lookup Expired Guest',
            'visitor_phone' => '+2348090006666',
            'visit_purpose' => 'Visit',
            'entry_method' => 'walk_in',
            'status' => 'approved',
            'scheduled_for' => now()->subHours(3),
            'expires_at' => now()->subMinutes(10),
        ]);

        $this->actingAs($guard)
            ->post(route('app.gate.lookup'), ['otp_code' => $pass->otp_code])
            ->assertOk()
            ->assertSee('Lookup Expired Guest')
            ->assertSee('Ask the host to issue a new pass')
            ->assertDontSee('Check in');
    }
}
