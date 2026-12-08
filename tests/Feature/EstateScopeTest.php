<?php

namespace Tests\Feature;

use App\Models\Estate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EstateScopeTest extends TestCase
{
    use RefreshDatabase;

    public function test_estate_admin_cannot_view_another_estates_users_or_details(): void
    {
        $this->seed();

        $estateA = Estate::query()->findOrFail(1);
        $estateB = Estate::query()->findOrFail(2);
        $adminA = User::query()->where('estate_id', $estateA->id)->where('role', 'estate_admin')->firstOrFail();
        $adminB = User::query()->where('estate_id', $estateB->id)->where('role', 'estate_admin')->firstOrFail();
        $residentB = User::factory()->create([
            'estate_id' => $estateB->id,
            'role' => 'resident',
            'preferred_otp_channel' => 'whatsapp',
            'email' => 'resident-b@securepass.test',
            'unit_number' => 'B-2',
            'password_set_at' => now(),
        ]);

        $this->actingAs($adminA)
            ->get(route('app.users.index'))
            ->assertOk()
            ->assertDontSee($adminB->email)
            ->assertDontSee($residentB->email)
            ->assertDontSee($estateB->name);

        $this->actingAs($adminA)->get(route('app.users.show', $adminB))->assertForbidden();
        $this->actingAs($adminA)->get(route('app.users.edit', $adminB))->assertForbidden();
        $this->actingAs($adminA)->get(route('app.users.show', $residentB))->assertForbidden();
        $this->actingAs($adminA)->get(route('app.users.edit', $residentB))->assertForbidden();
        $this->actingAs($adminA)
            ->put(route('app.users.update', $residentB), [
                'name' => 'Taken Over',
                'email' => $residentB->email,
                'role' => 'resident',
                'preferred_otp_channel' => 'whatsapp',
            ])
            ->assertForbidden();

        $this->actingAs($adminA)->get(route('app.estates.index'))->assertForbidden();
        $this->actingAs($adminA)->get(route('app.estates.show', $estateB))->assertForbidden();
        $this->actingAs($adminA)->get(route('app.estates.edit', $estateB))->assertForbidden();
        $this->actingAs($adminA)
            ->put(route('app.estates.update', $estateB), [
                'name' => 'Renamed From Elsewhere',
                'city' => $estateB->city,
                'state' => $estateB->state,
                'contact_phone' => $estateB->contact_phone,
                'contact_email' => $estateB->contact_email,
                'default_otp_channel' => 'whatsapp',
            ])
            ->assertForbidden();

        $this->assertNotSame('Renamed From Elsewhere', $estateB->fresh()->name);

        $this->actingAs($adminA)
            ->get(route('app.estates.show', $estateA))
            ->assertOk()
            ->assertSee($estateA->name)
            ->assertDontSee($estateB->contact_email);

        $this->actingAs($adminB)
            ->get(route('app.users.show', $residentB))
            ->assertOk()
            ->assertSee($residentB->email)
            ->assertDontSee($estateA->contact_email);

        $this->actingAs($adminB)
            ->get(route('app.users.edit', $adminB))
            ->assertOk();

        $this->actingAs($adminB)
            ->get(route('app.estates.show', $estateB))
            ->assertOk()
            ->assertSee($estateB->name)
            ->assertDontSee($estateA->contact_email);
    }
}
