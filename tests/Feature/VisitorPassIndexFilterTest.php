<?php

namespace Tests\Feature;

use App\Models\AccessEvent;
use App\Models\User;
use App\Models\VisitorPass;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VisitorPassIndexFilterTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_defaults_to_the_current_date(): void
    {
        $this->seed();

        $guard = User::query()->where('email', 'gate@oakviewsecurepass.app')->firstOrFail();
        $host = User::query()->where('email', 'ada@oakviewsecurepass.app')->firstOrFail();

        VisitorPass::create([
            'estate_id' => $host->estate_id,
            'host_user_id' => $host->id,
            'visitor_name' => 'Yesterday Guest',
            'visitor_phone' => '+2348090001111',
            'visit_purpose' => 'Visit',
            'entry_method' => 'walk_in',
            'status' => 'approved',
            'scheduled_for' => now()->subDay(),
            'expires_at' => now()->subDay()->addHours(2),
        ]);

        $this->actingAs($guard)
            ->get(route('app.passes.index'))
            ->assertOk()
            ->assertSee('Delivery Rider')
            ->assertSee('Kemi Balogun')
            ->assertDontSee('Yesterday Guest')
            ->assertSee('value="'.now()->toDateString().'"', false);
    }

    public function test_visitor_filter_matches_name(): void
    {
        $this->seed();

        $guard = User::query()->where('email', 'gate@oakviewsecurepass.app')->firstOrFail();

        $this->actingAs($guard)
            ->get(route('app.passes.index', ['visitor' => 'Kemi']))
            ->assertOk()
            ->assertSee('Kemi Balogun')
            ->assertDontSee('Delivery Rider');
    }

    public function test_entry_and_status_filters_narrow_results(): void
    {
        $this->seed();

        $guard = User::query()->where('email', 'gate@oakviewsecurepass.app')->firstOrFail();

        $this->actingAs($guard)
            ->get(route('app.passes.index', [
                'entry' => 'vehicle',
                'status' => 'approved',
            ]))
            ->assertOk()
            ->assertSee('Delivery Rider')
            ->assertDontSee('Kemi Balogun');
    }

    public function test_gate_filter_uses_access_events(): void
    {
        $this->seed();

        $guard = User::query()->where('email', 'gate@oakviewsecurepass.app')->firstOrFail();
        $host = User::query()->where('email', 'ada@oakviewsecurepass.app')->firstOrFail();
        $pass = VisitorPass::query()->where('visitor_name', 'Delivery Rider')->firstOrFail();

        AccessEvent::create([
            'estate_id' => $host->estate_id,
            'visitor_pass_id' => $pass->id,
            'gate_name' => 'North Gate',
            'event_type' => 'approved',
            'entry_method' => $pass->entry_method,
            'verified_by' => $guard->name,
            'event_time' => now(),
        ]);

        $this->actingAs($guard)
            ->get(route('app.passes.index', ['gate' => 'North Gate']))
            ->assertOk()
            ->assertSee('Delivery Rider')
            ->assertDontSee('Kemi Balogun');
    }

    public function test_host_filter_limits_results_to_that_host(): void
    {
        $this->seed();

        $guard = User::query()->where('email', 'gate@oakviewsecurepass.app')->firstOrFail();
        $host = User::query()->where('email', 'ada@oakviewsecurepass.app')->firstOrFail();
        $otherHost = User::factory()->create([
            'estate_id' => $host->estate_id,
            'role' => 'resident',
        ]);

        VisitorPass::create([
            'estate_id' => $otherHost->estate_id,
            'host_user_id' => $otherHost->id,
            'visitor_name' => 'Other Host Guest',
            'visitor_phone' => '+2348090002222',
            'visit_purpose' => 'Visit',
            'entry_method' => 'walk_in',
            'status' => 'approved',
            'scheduled_for' => now()->addMinutes(10),
        ]);

        $this->actingAs($guard)
            ->get(route('app.passes.index', ['host' => $otherHost->id]))
            ->assertOk()
            ->assertSee('Other Host Guest')
            ->assertDontSee('Delivery Rider')
            ->assertDontSee('Kemi Balogun');
    }
}
