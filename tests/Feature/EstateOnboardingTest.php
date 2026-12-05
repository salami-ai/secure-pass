<?php

namespace Tests\Feature;

use App\Jobs\SendUserInvitationEmail;
use App\Models\Estate;
use App\Models\EstateAccessRequest;
use App\Models\Gate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class EstateOnboardingTest extends TestCase
{
    use RefreshDatabase;

    public function test_approved_estate_admin_is_walked_through_onboarding(): void
    {
        $this->seed();
        Queue::fake();
        Mail::fake();

        $platformAdmin = User::query()->where('email', 'admin@securepass.app')->firstOrFail();

        $request = EstateAccessRequest::create([
            'contact_name' => 'Tola Adeyemi',
            'contact_email' => 'tola@greenfield.test',
            'contact_phone' => '+2348093332211',
            'estate_name' => 'Greenfield Court',
            'city' => 'Lagos',
            'state' => 'Lagos',
            'approximate_units' => 90,
            'requested_plan' => 'starter',
            'requested_billing_interval' => 'year',
            'wants_sms_addon' => false,
            'status' => 'pending',
            'source' => 'contact',
        ]);

        $this->actingAs($platformAdmin)
            ->post(route('app.platform.access-requests.approve', $request), [
                'subscription_plan' => 'starter',
                'billing_interval' => 'year',
                'max_units' => 80,
            ])
            ->assertRedirect(route('app.platform.access-requests.show', $request));

        $estate = Estate::query()->where('name', 'Greenfield Court')->firstOrFail();
        $admin = User::query()->where('email', 'tola@greenfield.test')->firstOrFail();

        $this->assertNull($estate->onboarding_completed_at);
        $this->assertSame('estate', $estate->onboarding_step);
        $this->assertTrue($estate->gates()->where('name', 'Main Gate')->exists());
        $this->assertNull($admin->password_set_at);

        Queue::assertPushed(SendUserInvitationEmail::class);

        $this->actingAs($admin)
            ->get(route('app.dashboard'))
            ->assertRedirect(route('app.onboarding.show'));

        $this->post(route('logout'));
        $this->app['auth']->forgetGuards();
        $this->flushSession();

        $token = Password::createToken($admin->fresh());

        $this->post(route('password.store'), [
            'token' => $token,
            'email' => $admin->email,
            'password' => 'greenfield-pass',
            'password_confirmation' => 'greenfield-pass',
        ])->assertRedirect(route('app.onboarding.show'));

        $this->assertAuthenticatedAs($admin->fresh());

        $this->actingAs($admin->fresh())
            ->get(route('app.onboarding.show'))
            ->assertOk()
            ->assertSee('Confirm estate details')
            ->assertSee('Greenfield Court');

        $this->actingAs($admin->fresh())
            ->post(route('app.onboarding.estate'), [
                'name' => 'Greenfield Court',
                'city' => 'Lekki',
                'state' => 'Lagos',
                'contact_phone' => '+2348093332211',
                'contact_email' => 'tola@greenfield.test',
                'default_otp_channel' => 'whatsapp_share',
                'whatsapp_enabled' => '1',
                'allow_resident_whatsapp_share' => '1',
            ])
            ->assertRedirect(route('app.onboarding.show'));

        $this->assertSame('gates', $estate->fresh()->onboarding_step);

        $this->actingAs($admin->fresh())
            ->post(route('app.onboarding.gates'), [
                'gate_names' => ['Main Gate', 'Pedestrian Gate'],
            ])
            ->assertRedirect(route('app.onboarding.show'));

        $this->assertSame('team', $estate->fresh()->onboarding_step);
        $this->assertTrue(Gate::query()->where('estate_id', $estate->id)->where('name', 'Pedestrian Gate')->exists());

        $this->actingAs($admin->fresh())
            ->post(route('app.onboarding.team'), [
                'guard_name' => 'Greenfield Guard',
                'guard_email' => 'gate@greenfield.test',
                'guard_gate' => 'Main Gate',
                'resident_name' => 'First Resident',
                'resident_email' => 'resident@greenfield.test',
                'resident_unit' => 'A-1',
            ])
            ->assertRedirect(route('app.onboarding.show'));

        $this->assertDatabaseHas('users', [
            'email' => 'gate@greenfield.test',
            'role' => 'guard',
            'estate_id' => $estate->id,
            'unit_number' => 'Main Gate',
            'password_set_at' => null,
        ]);
        $this->assertDatabaseHas('users', [
            'email' => 'resident@greenfield.test',
            'role' => 'resident',
            'estate_id' => $estate->id,
        ]);
        $this->assertSame('billing', $estate->fresh()->onboarding_step);

        $this->actingAs($admin->fresh())
            ->get(route('app.onboarding.show'))
            ->assertOk()
            ->assertSee('Trial and billing')
            ->assertSee('₦270,000');

        $this->actingAs($admin->fresh())
            ->post(route('app.onboarding.complete'))
            ->assertRedirect(route('app.dashboard'));

        $estate->refresh();
        $this->assertNotNull($estate->onboarding_completed_at);
        $this->assertSame('complete', $estate->onboarding_step);

        $this->actingAs($admin->fresh())
            ->get(route('app.dashboard'))
            ->assertOk()
            ->assertSee('Estate admin')
            ->assertSee('Greenfield Court');
    }

    public function test_seeded_estate_admin_is_not_forced_through_onboarding(): void
    {
        $this->seed();

        $admin = User::query()->where('email', 'samuel@maplegrovepass.app')->firstOrFail();

        $this->assertTrue($admin->estate->hasCompletedOnboarding());

        $this->actingAs($admin)
            ->get(route('app.dashboard'))
            ->assertOk()
            ->assertSee('Maple Grove Estate');
    }
}
