<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\ElectionNomination;
use App\Models\Estate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_account_changes_are_logged_without_secrets_and_stay_inside_the_estate(): void
    {
        $this->seed();
        Notification::fake();
        Http::fake();

        $oak = Estate::query()->findOrFail(1);
        $maple = Estate::query()->findOrFail(2);
        $oakAdmin = User::query()->where('email', 'ops@oakviewsecurepass.app')->firstOrFail();
        $mapleAdmin = User::query()->where('email', 'samuel@maplegrovepass.app')->firstOrFail();
        $platformAdmin = User::query()->where('email', 'admin@securepass.app')->firstOrFail();
        $resident = User::factory()->create([
            'estate_id' => $maple->id,
            'role' => 'resident',
            'preferred_otp_channel' => 'whatsapp',
            'email' => 'audit-resident@securepass.test',
            'unit_number' => 'D-4',
            'password_set_at' => now(),
        ]);

        $this->actingAs($mapleAdmin)
            ->put(route('app.users.update', $resident), [
                'name' => 'Audit Scoped Resident',
                'email' => $resident->email,
                'phone' => '+2348010004444',
                'unit_number' => 'D-4',
                'role' => 'resident',
                'preferred_otp_channel' => 'whatsapp',
            ])
            ->assertRedirect(route('app.users.show', $resident));

        $this->actingAs($oakAdmin)
            ->put(route('app.estates.update', $oak), [
                'name' => $oak->name,
                'city' => $oak->city,
                'state' => $oak->state,
                'contact_phone' => $oak->contact_phone,
                'contact_email' => $oak->contact_email,
                'default_otp_channel' => $oak->default_otp_channel,
                'whatsapp_enabled' => '1',
                'allow_resident_whatsapp_share' => '1',
                'sms_enabled' => '1',
                'paystack_public_key' => 'pk_test_DoNotStoreThisKey',
                'paystack_secret_key' => 'sk_test_DoNotStoreThisSecret',
            ])
            ->assertRedirect(route('app.estates.show', $oak));

        $this->post(route('nominations.store', $oak->slug), [
            'nominee_name' => 'Audit Nominee',
            'nominee_unit' => 'B-12',
            'nominee_contact' => '08030001111',
            'position' => 'chairman',
            'proposer_name' => 'Audit Proposer',
            'proposer_unit' => 'B-13',
            'seconder_name' => 'Audit Seconder',
            'seconder_unit' => 'B-14',
            'manifesto' => 'A short manifesto.',
        ])->assertRedirect(route('nominations.thanks', ['estate' => $oak->slug]));

        $nomination = ElectionNomination::query()->where('nominee_name', 'Audit Nominee')->firstOrFail();

        $this->actingAs($oakAdmin)
            ->post(route('app.nominations.accept', $nomination))
            ->assertRedirect();

        $this->post(route('logout'));
        $this->app['auth']->forgetGuards();
        $this->flushSession();

        $this->post('/login', [
            'email' => $mapleAdmin->email,
            'password' => 'Wrong-Secret-99',
        ])->assertSessionHasErrors('email');

        $this->post('/forgot-password', [
            'email' => $mapleAdmin->email,
        ])->assertSessionHasNoErrors();

        $this->post('/login', [
            'email' => $mapleAdmin->email,
            'password' => 'password',
        ])->assertRedirect();

        $this->actingAs($mapleAdmin)
            ->put(route('app.profile.update'), [
                'name' => $mapleAdmin->name,
                'email' => $mapleAdmin->email,
                'phone' => '+2348010008888',
                'unit_number' => $mapleAdmin->unit_number,
                'preferred_otp_channel' => $mapleAdmin->preferred_otp_channel,
                'whatsapp_number' => $mapleAdmin->whatsapp_number,
            ])
            ->assertRedirect();

        $this->actingAs($mapleAdmin)
            ->put(route('app.profile.password'), [
                'current_password' => 'password',
                'password' => 'Estate-Audit-4821',
                'password_confirmation' => 'Estate-Audit-4821',
            ])
            ->assertRedirect();

        $this->actingAs($platformAdmin)
            ->put(route('app.platform.subscriptions.update', $maple), [
                'subscription_plan' => 'growth',
                'billing_interval' => 'month',
                'subscription_status' => 'trial',
                'sms_billing_status' => 'disabled',
                'max_units' => 181,
            ])
            ->assertRedirect();

        $this->assertTrue(
            AuditLog::query()->where('action', 'user.updated')->where('estate_id', $maple->id)->exists()
        );
        $this->assertTrue(
            AuditLog::query()->where('action', 'estate.updated')->where('estate_id', $oak->id)->exists()
        );
        $this->assertTrue(
            AuditLog::query()->where('action', 'nomination.submitted')->where('estate_id', $oak->id)->exists()
        );
        $this->assertTrue(
            AuditLog::query()->where('action', 'nomination.accepted')->where('estate_id', $oak->id)->exists()
        );
        $this->assertTrue(
            AuditLog::query()->where('action', 'auth.login_failed')->where('estate_id', $maple->id)->exists()
        );
        $this->assertTrue(
            AuditLog::query()->where('action', 'auth.login')->where('estate_id', $maple->id)->exists()
        );
        $this->assertTrue(
            AuditLog::query()->where('action', 'auth.password_reset_requested')->where('estate_id', $maple->id)->exists()
        );
        $this->assertTrue(
            AuditLog::query()->where('action', 'settings.profile_updated')->where('estate_id', $maple->id)->exists()
        );
        $this->assertTrue(
            AuditLog::query()->where('action', 'settings.password_changed')->where('estate_id', $maple->id)->exists()
        );
        $this->assertTrue(
            AuditLog::query()->where('action', 'estate.subscription_updated')->where('estate_id', $maple->id)->exists()
        );

        $stored = AuditLog::query()->get()->toJson();
        $this->assertStringNotContainsString('Wrong-Secret-99', $stored);
        $this->assertStringNotContainsString('Estate-Audit-4821', $stored);
        $this->assertStringNotContainsString('sk_test_DoNotStoreThisSecret', $stored);
        $this->assertStringNotContainsString('pk_test_DoNotStoreThisKey', $stored);
        $this->assertStringNotContainsString('"password"', $stored);

        $this->actingAs($mapleAdmin)
            ->get(route('app.audit.index'))
            ->assertOk()
            ->assertSee('Audit Scoped Resident')
            ->assertSee('Samuel Ibrahim signed in')
            ->assertSee('changed their password')
            ->assertDontSee('Accepted nomination of Audit Nominee')
            ->assertDontSee('paystack secret key updated')
            ->assertDontSee('Kemi Balogun');

        $this->actingAs($oakAdmin)
            ->get(route('app.audit.index'))
            ->assertOk()
            ->assertSee('Accepted nomination of Audit Nominee')
            ->assertSee('paystack secret key updated')
            ->assertDontSee('Audit Scoped Resident')
            ->assertDontSee('Samuel Ibrahim signed in')
            ->assertDontSee('Updated subscription for Maple Grove Estate')
            ->assertDontSee('sk_test_DoNotStoreThisSecret');
    }
}
