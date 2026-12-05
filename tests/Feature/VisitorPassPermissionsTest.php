<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\VisitorPass;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VisitorPassPermissionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_host_can_edit_open_pass_but_not_after_check_in(): void
    {
        $this->seed();

        $host = User::query()->where('email', 'ada@oakviewsecurepass.app')->firstOrFail();
        $openPass = VisitorPass::query()
            ->where('host_user_id', $host->id)
            ->where('status', 'approved')
            ->firstOrFail();

        $this->actingAs($host)
            ->get(route('app.passes.edit', $openPass))
            ->assertOk();

        $checkedIn = VisitorPass::query()
            ->where('visitor_name', 'Kemi Balogun')
            ->firstOrFail();

        $this->actingAs($host)
            ->get(route('app.passes.edit', $checkedIn))
            ->assertForbidden();
    }

    public function test_guard_cannot_edit_but_can_check_in_and_out(): void
    {
        $this->seed();

        $guard = User::query()->where('email', 'gate@oakviewsecurepass.app')->firstOrFail();
        $pass = VisitorPass::query()
            ->where('visitor_name', 'Delivery Rider')
            ->firstOrFail();

        $this->actingAs($guard)
            ->get(route('app.passes.edit', $pass))
            ->assertForbidden();

        $this->actingAs($guard)
            ->get(route('app.passes.create'))
            ->assertForbidden();

        $this->actingAs($guard)
            ->post(route('app.passes.check-in', $pass))
            ->assertRedirect();

        $this->assertDatabaseHas('visitor_passes', [
            'id' => $pass->id,
            'status' => 'checked_in',
        ]);

        $this->actingAs($guard)
            ->post(route('app.passes.check-out', $pass))
            ->assertRedirect();

        $this->assertDatabaseHas('visitor_passes', [
            'id' => $pass->id,
            'status' => 'checked_out',
        ]);
    }

    public function test_estate_admin_can_view_and_deny_but_not_edit_or_check_in(): void
    {
        $this->seed();

        $admin = User::query()->where('email', 'samuel@maplegrovepass.app')->firstOrFail();
        $host = User::factory()->create([
            'estate_id' => $admin->estate_id,
            'role' => 'resident',
            'preferred_otp_channel' => 'whatsapp',
            'password_set_at' => now(),
        ]);

        $pass = VisitorPass::create([
            'estate_id' => $admin->estate_id,
            'host_user_id' => $host->id,
            'visitor_name' => 'Maple Guest',
            'visitor_phone' => '+234 809 000 0001',
            'visit_purpose' => 'Visit',
            'entry_method' => 'walk_in',
            'status' => 'approved',
            'scheduled_for' => now()->addHour(),
            'expires_at' => now()->addHours(4),
        ]);

        $this->actingAs($admin)
            ->get(route('app.passes.show', $pass))
            ->assertOk()
            ->assertSee('Deny pass')
            ->assertDontSee('>Edit</a>', false)
            ->assertDontSee($pass->visitor_phone)
            ->assertDontSee('Phone:');

        $this->actingAs($admin)
            ->get(route('app.passes.edit', $pass))
            ->assertForbidden();

        $this->actingAs($admin)
            ->post(route('app.passes.check-in', $pass))
            ->assertForbidden();

        $this->actingAs($admin)
            ->post(route('app.passes.deny', $pass))
            ->assertRedirect();

        $this->assertDatabaseHas('visitor_passes', [
            'id' => $pass->id,
            'status' => 'denied',
        ]);
    }

    public function test_host_can_cancel_own_open_pass(): void
    {
        $this->seed();

        $host = User::query()->where('email', 'ada@oakviewsecurepass.app')->firstOrFail();
        $pass = VisitorPass::query()
            ->where('host_user_id', $host->id)
            ->where('status', 'approved')
            ->firstOrFail();

        $this->actingAs($host)
            ->post(route('app.passes.deny', $pass))
            ->assertRedirect();

        $this->assertDatabaseHas('visitor_passes', [
            'id' => $pass->id,
            'status' => 'denied',
        ]);
    }

    public function test_guard_cannot_check_in_pending_pass_until_host_approves(): void
    {
        $this->seed();

        $host = User::query()->where('email', 'ada@oakviewsecurepass.app')->firstOrFail();
        $guard = User::query()->where('email', 'gate@oakviewsecurepass.app')->firstOrFail();

        $pass = VisitorPass::create([
            'estate_id' => $host->estate_id,
            'host_user_id' => $host->id,
            'visitor_name' => 'Pending Guest',
            'visitor_phone' => '+234 809 111 0000',
            'visit_purpose' => 'Visit',
            'entry_method' => 'walk_in',
            'status' => 'pending',
            'scheduled_for' => now()->addHour(),
            'expires_at' => now()->addHours(3),
        ]);

        $this->actingAs($guard)
            ->post(route('app.passes.check-in', $pass))
            ->assertStatus(422);

        $this->assertDatabaseHas('visitor_passes', [
            'id' => $pass->id,
            'status' => 'pending',
        ]);

        $this->actingAs($host)
            ->post(route('app.passes.approve', $pass))
            ->assertRedirect();

        $this->assertDatabaseHas('visitor_passes', [
            'id' => $pass->id,
            'status' => 'approved',
        ]);

        $this->actingAs($guard)
            ->post(route('app.passes.check-in', $pass))
            ->assertRedirect();

        $this->assertDatabaseHas('visitor_passes', [
            'id' => $pass->id,
            'status' => 'checked_in',
        ]);
    }
}
