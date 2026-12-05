<?php

namespace Tests\Feature;

use App\Models\Estate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserIndexFilterTest extends TestCase
{
    use RefreshDatabase;

    public function test_users_page_shows_filters(): void
    {
        $this->seed();

        $admin = User::query()->where('email', 'admin@securepass.app')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('app.users.index'))
            ->assertOk()
            ->assertSee('Search')
            ->assertSee('All estates')
            ->assertSee('All roles')
            ->assertSee('Invite pending')
            ->assertSee('Ada Nwosu')
            ->assertSee('Samuel Ibrahim');
    }

    public function test_search_matches_name_email_and_unit(): void
    {
        $this->seed();

        $admin = User::query()->where('email', 'admin@securepass.app')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('app.users.index', ['q' => 'Ada']))
            ->assertOk()
            ->assertSee('Ada Nwosu')
            ->assertDontSee('Samuel Ibrahim')
            ->assertDontSee('Security Desk');

        $this->actingAs($admin)
            ->get(route('app.users.index', ['q' => 'samuel@maplegrovepass.app']))
            ->assertOk()
            ->assertSee('Samuel Ibrahim')
            ->assertDontSee('Ada Nwosu');

        $this->actingAs($admin)
            ->get(route('app.users.index', ['q' => 'A-12']))
            ->assertOk()
            ->assertSee('Ada Nwosu')
            ->assertDontSee('Samuel Ibrahim');
    }

    public function test_role_filter_narrows_results(): void
    {
        $this->seed();

        $admin = User::query()->where('email', 'admin@securepass.app')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('app.users.index', ['role' => 'guard']))
            ->assertOk()
            ->assertSee('Security Desk')
            ->assertDontSee('Ada Nwosu')
            ->assertDontSee('Samuel Ibrahim');
    }

    public function test_status_filter_shows_pending_invites(): void
    {
        $this->seed();

        $admin = User::query()->where('email', 'admin@securepass.app')->firstOrFail();
        $estate = Estate::query()->where('name', 'Oakview Residency')->firstOrFail();

        User::factory()->invitationPending()->create([
            'estate_id' => $estate->id,
            'name' => 'Pending Guard',
            'email' => 'pending@oakviewsecurepass.app',
            'role' => 'guard',
        ]);

        $this->actingAs($admin)
            ->get(route('app.users.index', ['status' => 'pending']))
            ->assertOk()
            ->assertSee('Pending Guard')
            ->assertDontSee('Ada Nwosu');

        $this->actingAs($admin)
            ->get(route('app.users.index', ['status' => 'active']))
            ->assertOk()
            ->assertSee('Ada Nwosu')
            ->assertDontSee('Pending Guard');
    }

    public function test_estate_filter_is_limited_to_platform_admins(): void
    {
        $this->seed();

        $admin = User::query()->where('email', 'admin@securepass.app')->firstOrFail();
        $oakview = Estate::query()->where('name', 'Oakview Residency')->firstOrFail();
        $estateAdmin = User::query()->where('email', 'ops@oakviewsecurepass.app')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('app.users.index', ['estate_id' => $oakview->id]))
            ->assertOk()
            ->assertSee('Ada Nwosu')
            ->assertSee('Oakview Operations')
            ->assertDontSee('Samuel Ibrahim');

        $this->actingAs($estateAdmin)
            ->get(route('app.users.index'))
            ->assertOk()
            ->assertSee('Ada Nwosu')
            ->assertDontSee('All estates')
            ->assertDontSee('Samuel Ibrahim');

        $maple = Estate::query()->where('name', 'Maple Grove Estate')->firstOrFail();

        $this->actingAs($estateAdmin)
            ->get(route('app.users.index', ['estate_id' => $maple->id]))
            ->assertOk()
            ->assertSee('Ada Nwosu')
            ->assertDontSee('Samuel Ibrahim');
    }

    public function test_users_page_shows_outstanding_security_levy(): void
    {
        $this->seed();

        $admin = User::query()->where('email', 'ops@oakviewsecurepass.app')->firstOrFail();
        $ada = User::query()->where('email', 'ada@oakviewsecurepass.app')->firstOrFail();
        $guard = User::query()->where('email', 'gate@oakviewsecurepass.app')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('app.users.index'))
            ->assertOk()
            ->assertSee('Levy owing')
            ->assertSee('₦15,000')
            ->assertSee($ada->name);

        $this->assertSame('—', $guard->fresh()->load('estate')->outstandingLevyLabel());
    }
}
