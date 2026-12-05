<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditTrailAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_estate_admin_can_view_own_estate_audit_trail(): void
    {
        $this->seed();

        $admin = User::query()->where('email', 'samuel@maplegrovepass.app')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('app.audit.index'))
            ->assertOk()
            ->assertSee('Audit trail')
            ->assertSee('Ngozi Peters')
            ->assertDontSee('Kemi Balogun');
    }

    public function test_platform_admin_can_view_cross_estate_audit_trail(): void
    {
        $this->seed();

        $admin = User::query()->where('email', 'admin@securepass.app')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('app.audit.index'))
            ->assertOk()
            ->assertSee('Kemi Balogun')
            ->assertSee('Ngozi Peters');
    }

    public function test_guard_cannot_access_audit_trail(): void
    {
        $this->seed();

        $guard = User::query()->where('email', 'gate@oakviewsecurepass.app')->firstOrFail();

        $this->actingAs($guard)
            ->get(route('app.audit.index'))
            ->assertForbidden();
    }

    public function test_resident_cannot_access_audit_trail(): void
    {
        $this->seed();

        $resident = User::query()->where('email', 'ada@oakviewsecurepass.app')->firstOrFail();

        $this->actingAs($resident)
            ->get(route('app.audit.index'))
            ->assertForbidden();
    }
}
