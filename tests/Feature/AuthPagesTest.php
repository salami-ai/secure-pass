<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_view_auth_pages(): void
    {
        $this->seed();

        $this->get(route('login'))->assertOk()->assertSee('Welcome back');
        $this->get('/register')->assertNotFound();
        $this->post('/register')->assertNotFound();
        $this->get(route('password.request'))->assertOk()->assertSee('Reset your password');
    }

    public function test_user_can_login_and_reach_dashboard(): void
    {
        $this->seed();

        $this->post(route('login'), [
            'email' => 'ada@oakviewsecurepass.app',
            'password' => 'password',
        ])->assertRedirect(route('app.dashboard'));

        $this->get(route('app.dashboard'))
            ->assertOk()
            ->assertSee('My visitors')
            ->assertSee('Ada Nwosu');
    }

    public function test_estate_admin_sees_tenant_dashboard(): void
    {
        $this->seed();

        $admin = User::query()->where('email', 'samuel@maplegrovepass.app')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('app.dashboard'))
            ->assertOk()
            ->assertSee('Estate admin')
            ->assertSee('Maple Grove Estate')
            ->assertSee('Upcoming arrivals');
    }

    public function test_guard_sees_gate_dashboard_and_can_check_in(): void
    {
        $this->seed();

        $guard = User::query()->where('email', 'gate@oakviewsecurepass.app')->firstOrFail();
        $pass = \App\Models\VisitorPass::query()
            ->where('visitor_name', 'Delivery Rider')
            ->firstOrFail();

        $this->actingAs($guard)
            ->get(route('app.dashboard'))
            ->assertOk()
            ->assertSee('Gate desk')
            ->assertSee('Live gate queue');

        $this->actingAs($guard)
            ->post(route('app.passes.check-in', $pass))
            ->assertRedirect();

        $this->assertDatabaseHas('visitor_passes', [
            'id' => $pass->id,
            'status' => 'checked_in',
        ]);
    }

    public function test_platform_admin_can_manage_estates_crud(): void
    {
        $this->seed();

        $admin = User::query()->where('email', 'admin@securepass.app')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('app.estates.index'))
            ->assertOk()
            ->assertSee('Oakview Residency');

        $this->actingAs($admin)
            ->post(route('app.estates.store'), [
                'name' => 'Palm Court Estate',
                'city' => 'Ibadan',
                'state' => 'Oyo',
                'contact_phone' => '+234 801 000 1111',
                'contact_email' => 'ops@palmcourt.test',
                'subscription_plan' => 'starter',
                'billing_interval' => 'month',
                'subscription_status' => 'trial',
                'max_units' => 90,
                'default_otp_channel' => 'whatsapp_share',
                'sms_billing_status' => 'disabled',
                'whatsapp_enabled' => '1',
                'allow_resident_whatsapp_share' => '1',
            ])
            ->assertRedirect(route('app.estates.index'));

        $this->assertDatabaseHas('estates', [
            'name' => 'Palm Court Estate',
            'city' => 'Ibadan',
        ]);
    }

    public function test_resident_can_create_visitor_pass(): void
    {
        $this->seed();

        $resident = User::query()->where('email', 'ada@oakviewsecurepass.app')->firstOrFail();

        $this->actingAs($resident)
            ->post(route('app.passes.store'), [
                'visitor_name' => 'Tunde Guest',
                'visitor_phone' => '+234 809 111 2222',
                'visit_purpose' => 'Delivery',
                'entry_method' => 'walk_in',
                'status' => 'approved',
                'scheduled_for' => now()->addHours(2)->format('Y-m-d H:i:s'),
                'notes' => 'Front desk',
            ])
            ->assertRedirect(route('app.passes.index'));

        $this->assertDatabaseHas('visitor_passes', [
            'visitor_name' => 'Tunde Guest',
            'host_user_id' => $resident->id,
        ]);
    }
}
