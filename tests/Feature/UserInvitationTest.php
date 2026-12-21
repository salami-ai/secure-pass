<?php

namespace Tests\Feature;

use App\Jobs\SendUserInvitationEmail;
use App\Mail\UserInvitationMail;
use App\Models\Estate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class UserInvitationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_invites_user_without_setting_password(): void
    {
        $this->seed();
        Queue::fake();

        $admin = User::query()->where('email', 'admin@securepass.app')->firstOrFail();
        $estate = Estate::query()->where('name', 'Oakview Residency')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('app.users.create'))
            ->assertOk()
            ->assertSee('Send invite')
            ->assertDontSee('Confirm password');

        $this->actingAs($admin)
            ->post(route('app.users.store'), [
                'name' => 'New Guard',
                'email' => 'newguard@oakviewsecurepass.app',
                'phone' => '+234 801 555 9999',
                'unit_number' => 'Gate 2',
                'role' => 'guard',
                'estate_id' => $estate->id,
                'preferred_otp_channel' => 'whatsapp',
                'whatsapp_number' => '+234 801 555 9999',
            ])
            ->assertRedirect();

        $invited = User::query()->where('email', 'newguard@oakviewsecurepass.app')->firstOrFail();

        $this->assertNull($invited->password_set_at);

        Queue::assertPushed(SendUserInvitationEmail::class, function (SendUserInvitationEmail $job) use ($invited) {
            return $job->user->is($invited);
        });
    }

    public function test_invitation_job_sends_estate_branded_email(): void
    {
        $this->seed();
        Mail::fake();

        $estate = Estate::query()->where('name', 'Oakview Residency')->firstOrFail();
        $user = User::factory()->invitationPending()->create([
            'estate_id' => $estate->id,
            'role' => 'guard',
            'preferred_otp_channel' => 'whatsapp',
            'email' => 'branded@oakviewsecurepass.app',
            'name' => 'Branded Guard',
        ]);

        (new SendUserInvitationEmail($user))->handle();

        Mail::assertSent(UserInvitationMail::class, function (UserInvitationMail $mail) use ($user) {
            return $mail->hasTo($user->email)
                && str_contains($mail->envelope()->subject, 'Oakview Residency')
                && str_contains($mail->envelope()->from->name, 'Oakview Residency');
        });

        $this->assertNotNull($user->fresh()->invitation_sent_at);
    }

    public function test_invited_user_can_create_password_and_sign_in(): void
    {
        $this->seed();

        $estate = Estate::query()->firstOrFail();
        $user = User::factory()->invitationPending()->create([
            'estate_id' => $estate->id,
            'role' => 'resident',
            'preferred_otp_channel' => 'whatsapp',
            'email' => 'invited@securepass.app',
        ]);

        $token = Password::createToken($user);

        $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))
            ->assertOk()
            ->assertSee('Create your password');

        $this->post(route('password.store'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'new-secure-pass',
            'password_confirmation' => 'new-secure-pass',
        ])->assertRedirect(route('app.dashboard'));

        $this->assertNotNull($user->fresh()->password_set_at);
        $this->assertAuthenticatedAs($user);
    }

    public function test_admin_can_resend_invitation_for_pending_users(): void
    {
        $this->seed();
        Queue::fake();

        $admin = User::query()->where('email', 'admin@securepass.app')->firstOrFail();
        $estate = Estate::query()->firstOrFail();
        $user = User::factory()->invitationPending()->create([
            'estate_id' => $estate->id,
            'role' => 'resident',
            'preferred_otp_channel' => 'whatsapp',
            'email' => 'pending@securepass.app',
        ]);

        $this->actingAs($admin)
            ->post(route('app.users.resend-invitation', $user))
            ->assertRedirect();

        Queue::assertPushed(SendUserInvitationEmail::class, function (SendUserInvitationEmail $job) use ($user) {
            return $job->user->is($user);
        });
    }

    public function test_estate_admin_cannot_invite_or_manage_estate_admins(): void
    {
        $this->seed();
        Queue::fake();

        $estateAdmin = User::query()->where('email', 'samuel@maplegrovepass.app')->firstOrFail();
        $estate = $estateAdmin->estate;

        $this->actingAs($estateAdmin)
            ->get(route('app.users.create'))
            ->assertOk()
            ->assertSee('value="guard"', false)
            ->assertSee('value="resident"', false)
            ->assertDontSee('value="estate_admin"', false);

        $this->actingAs($estateAdmin)
            ->post(route('app.users.store'), [
                'name' => 'Shadow Admin',
                'email' => 'shadow@maplegrovepass.app',
                'role' => 'estate_admin',
                'estate_id' => $estate->id,
                'preferred_otp_channel' => 'whatsapp',
            ])
            ->assertSessionHasErrors('role');

        $this->assertDatabaseMissing('users', [
            'email' => 'shadow@maplegrovepass.app',
        ]);

        $otherEstateAdmin = User::query()->where('email', 'ops@oakviewsecurepass.app')->firstOrFail();

        $this->actingAs($estateAdmin)
            ->get(route('app.users.show', $otherEstateAdmin))
            ->assertForbidden();

        $this->actingAs($estateAdmin)
            ->get(route('app.users.edit', $otherEstateAdmin))
            ->assertForbidden();

        $this->actingAs($estateAdmin)
            ->put(route('app.users.update', $otherEstateAdmin), [
                'name' => $otherEstateAdmin->name,
                'email' => $otherEstateAdmin->email,
                'role' => 'guard',
                'preferred_otp_channel' => 'whatsapp',
            ])
            ->assertForbidden();
    }

    public function test_estate_two_admin_can_view_and_edit_users_in_that_estate_only(): void
    {
        $this->seed();

        $estate = Estate::query()->findOrFail(2);
        $admin = User::query()
            ->where('estate_id', $estate->id)
            ->where('role', 'estate_admin')
            ->firstOrFail();

        $peer = User::factory()->create([
            'estate_id' => $estate->id,
            'role' => 'estate_admin',
            'preferred_otp_channel' => 'whatsapp',
            'email' => 'peer-estate-2@securepass.test',
            'password_set_at' => now(),
        ]);

        $resident = User::factory()->create([
            'estate_id' => $estate->id,
            'role' => 'resident',
            'preferred_otp_channel' => 'whatsapp',
            'email' => 'resident-estate-2@securepass.test',
            'unit_number' => 'A-2',
            'password_set_at' => now(),
        ]);

        $otherEstateResident = User::query()
            ->where('estate_id', '!=', $estate->id)
            ->where('role', 'resident')
            ->firstOrFail();

        $this->actingAs($admin)
            ->get(route('app.users.show', $peer))
            ->assertOk()
            ->assertSee($peer->email);

        $this->actingAs($admin)
            ->get(route('app.users.edit', $peer))
            ->assertOk()
            ->assertSee('value="estate_admin"', false);

        $this->actingAs($admin)
            ->put(route('app.users.update', $peer), [
                'name' => 'Peer Admin Updated',
                'email' => $peer->email,
                'phone' => '+234 801 000 0002',
                'role' => 'estate_admin',
                'preferred_otp_channel' => 'whatsapp',
            ])
            ->assertRedirect(route('app.users.show', $peer));

        $this->assertSame('Peer Admin Updated', $peer->fresh()->name);
        $this->assertSame($estate->id, $peer->fresh()->estate_id);

        $this->actingAs($admin)
            ->get(route('app.users.show', $resident))
            ->assertOk();

        $this->actingAs($admin)
            ->get(route('app.users.edit', $resident))
            ->assertOk();

        $this->actingAs($admin)
            ->get(route('app.users.show', $otherEstateResident))
            ->assertForbidden();

        $this->actingAs($admin)
            ->get(route('app.users.edit', $otherEstateResident))
            ->assertForbidden();

        $this->actingAs($admin)
            ->put(route('app.users.update', $resident), [
                'name' => $resident->name,
                'email' => $resident->email,
                'role' => 'estate_admin',
                'preferred_otp_channel' => 'whatsapp',
            ])
            ->assertSessionHasErrors('role');
    }

    public function test_estate_admin_can_invite_guards_and_residents(): void
    {
        $this->seed();
        Queue::fake();

        $estateAdmin = User::query()->where('email', 'samuel@maplegrovepass.app')->firstOrFail();

        $this->actingAs($estateAdmin)
            ->post(route('app.users.store'), [
                'name' => 'Maple Guard',
                'email' => 'gate@maplegrovepass.app',
                'role' => 'guard',
                'preferred_otp_channel' => 'whatsapp',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('users', [
            'email' => 'gate@maplegrovepass.app',
            'role' => 'guard',
            'estate_id' => $estateAdmin->estate_id,
        ]);

        Queue::assertPushed(SendUserInvitationEmail::class);
    }

    public function test_estate_admin_can_invite_a_resident(): void
    {
        $this->seed();
        Queue::fake();

        $estateAdmin = User::query()->where('email', 'samuel@maplegrovepass.app')->firstOrFail();

        $this->actingAs($estateAdmin)
            ->post(route('app.users.store'), [
                'name' => 'New Resident',
                'email' => 'resident@maplegrovepass.app',
                'role' => 'resident',
                'unit_number' => 'B-14',
                'preferred_otp_channel' => 'whatsapp',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('users', [
            'email' => 'resident@maplegrovepass.app',
            'role' => 'resident',
            'estate_id' => $estateAdmin->estate_id,
            'password_set_at' => null,
        ]);

        Queue::assertPushed(SendUserInvitationEmail::class);
    }
}
