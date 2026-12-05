<?php

namespace Tests\Feature;

use App\Models\Estate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlatformAdminAreaTest extends TestCase
{
    use RefreshDatabase;

    public function test_platform_admin_is_redirected_to_platform_overview(): void
    {
        $this->seed();

        $admin = User::query()->where('email', 'admin@securepass.app')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('app.dashboard'))
            ->assertRedirect(route('app.platform.overview'));

        $this->actingAs($admin)
            ->get(route('app.platform.overview'))
            ->assertOk()
            ->assertSee('Platform overview')
            ->assertSee('Subscriptions');
    }

    public function test_non_platform_users_cannot_access_platform_area(): void
    {
        $this->seed();

        $resident = User::query()->where('email', 'ada@oakviewsecurepass.app')->firstOrFail();

        $this->actingAs($resident)
            ->get(route('app.platform.overview'))
            ->assertForbidden();

        $this->actingAs($resident)
            ->get(route('app.platform.subscriptions'))
            ->assertForbidden();
    }

    public function test_platform_admin_can_update_estate_subscription_and_sms(): void
    {
        $this->seed();

        $admin = User::query()->where('email', 'admin@securepass.app')->firstOrFail();
        $estate = Estate::query()->where('name', 'Oakview Residency')->firstOrFail();

        $this->actingAs($admin)
            ->put(route('app.platform.subscriptions.update', $estate), [
                'subscription_plan' => 'enterprise',
                'billing_interval' => 'year',
                'subscription_status' => 'active',
                'max_units' => 500,
                'subscription_renews_at' => now()->addYear()->toDateString(),
                'sms_enabled' => '1',
                'sms_billing_status' => 'active',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('estates', [
            'id' => $estate->id,
            'subscription_plan' => 'enterprise',
            'billing_interval' => 'year',
            'subscription_status' => 'active',
            'max_units' => 500,
            'sms_enabled' => 1,
            'sms_billing_status' => 'active',
        ]);
    }

    public function test_platform_support_search_finds_tenant_records(): void
    {
        $this->seed();

        $admin = User::query()->where('email', 'admin@securepass.app')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('app.platform.support', ['q' => 'Oakview']))
            ->assertOk()
            ->assertSee('Oakview Residency')
            ->assertSee('ada@oakviewsecurepass.app');
    }
}
