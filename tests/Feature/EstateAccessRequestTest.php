<?php

namespace Tests\Feature;

use App\Jobs\NotifyEstateAccessRequestSubmitted;
use App\Jobs\SendUserInvitationEmail;
use App\Mail\EstateAccessRequestDecisionMail;
use App\Models\Estate;
use App\Models\EstateAccessRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class EstateAccessRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_submit_access_request(): void
    {
        $this->seed();
        Queue::fake();

        $this->post(route('contact.submit'), [
            'name' => 'Chioma Okeke',
            'email' => 'chioma@palmcourt.test',
            'phone' => '08091234567',
            'estate_name' => 'Palm Court Estate',
            'city' => 'Ibadan',
            'state' => 'Oyo',
            'units' => 140,
            'requested_plan' => 'growth',
            'requested_billing_interval' => 'year',
            'wants_sms_addon' => '1',
            'message' => 'Two gates and WhatsApp Business available.',
            'source' => 'contact',
            'privacy_consent' => '1',
        ])->assertRedirect(route('contact'));

        $this->assertDatabaseHas('estate_access_requests', [
            'estate_name' => 'Palm Court Estate',
            'contact_email' => 'chioma@palmcourt.test',
            'status' => 'pending',
            'requested_plan' => 'growth',
            'requested_billing_interval' => 'year',
            'wants_sms_addon' => 1,
        ]);

        Queue::assertPushed(NotifyEstateAccessRequestSubmitted::class);
    }

    public function test_duplicate_pending_request_is_blocked(): void
    {
        $this->seed();

        EstateAccessRequest::create([
            'contact_name' => 'Existing',
            'contact_email' => 'ops@newestate.test',
            'estate_name' => 'New Estate',
            'city' => 'Lagos',
            'state' => 'Lagos',
            'requested_plan' => 'starter',
            'status' => 'pending',
        ]);

        $this->from(route('contact'))
            ->post(route('contact.submit'), [
                'name' => 'Another Person',
                'email' => 'ops@newestate.test',
                'estate_name' => 'Different Name',
                'city' => 'Lagos',
                'state' => 'Lagos',
                'phone' => '08091112233',
                'requested_plan' => 'starter',
                'requested_billing_interval' => 'month',
                'privacy_consent' => '1',
            ])
            ->assertRedirect(route('contact'))
            ->assertSessionHas('error');

        $this->assertSame(1, EstateAccessRequest::query()->count());
    }

    public function test_platform_admin_can_approve_request_and_invite_estate_admin(): void
    {
        $this->seed();
        Queue::fake();
        Mail::fake();

        $admin = User::query()->where('email', 'admin@securepass.app')->firstOrFail();

        $request = EstateAccessRequest::create([
            'contact_name' => 'Ada Estate Lead',
            'contact_email' => 'lead@riverbank.test',
            'contact_phone' => '+2348091112233',
            'estate_name' => 'Riverbank Residences',
            'city' => 'Port Harcourt',
            'state' => 'Rivers',
            'approximate_units' => 180,
            'requested_plan' => 'growth',
            'wants_sms_addon' => false,
            'status' => 'pending',
            'source' => 'contact',
        ]);

        $this->actingAs($admin)
            ->post(route('app.platform.access-requests.approve', $request), [
                'subscription_plan' => 'growth',
                'billing_interval' => 'month',
                'max_units' => 250,
                'admin_notes' => 'Approved after call.',
            ])
            ->assertRedirect(route('app.platform.access-requests.show', $request));

        $request->refresh();

        $this->assertSame('approved', $request->status);
        $this->assertNotNull($request->estate_id);
        $this->assertNotNull($request->estate_admin_user_id);

        $this->assertDatabaseHas('estates', [
            'id' => $request->estate_id,
            'name' => 'Riverbank Residences',
            'subscription_status' => 'trial',
            'subscription_plan' => 'growth',
        ]);

        $estate = Estate::query()->findOrFail($request->estate_id);
        $this->assertNotNull($estate->trial_ends_at);
        $this->assertTrue($estate->trial_ends_at->between(now()->addDays(6), now()->addDays(8)));
        $this->assertNull($estate->onboarding_completed_at);
        $this->assertSame('estate', $estate->onboarding_step);
        $this->assertDatabaseHas('gates', [
            'estate_id' => $estate->id,
            'name' => 'Main Gate',
        ]);

        $this->assertDatabaseHas('users', [
            'id' => $request->estate_admin_user_id,
            'email' => 'lead@riverbank.test',
            'role' => 'estate_admin',
            'estate_id' => $request->estate_id,
            'password_set_at' => null,
        ]);

        Queue::assertPushed(SendUserInvitationEmail::class);
        Mail::assertQueued(EstateAccessRequestDecisionMail::class);
    }

    public function test_platform_admin_can_reject_request(): void
    {
        $this->seed();
        Mail::fake();

        $admin = User::query()->where('email', 'admin@securepass.app')->firstOrFail();

        $request = EstateAccessRequest::create([
            'contact_name' => 'Rejected Lead',
            'contact_email' => 'reject@example.test',
            'estate_name' => 'Incomplete Estate',
            'city' => 'Lagos',
            'state' => 'Lagos',
            'requested_plan' => 'starter',
            'status' => 'pending',
        ]);

        $this->actingAs($admin)
            ->post(route('app.platform.access-requests.reject', $request), [
                'admin_notes' => 'Please provide a clearer unit count and gate details.',
            ])
            ->assertRedirect(route('app.platform.access-requests.show', $request));

        $this->assertDatabaseHas('estate_access_requests', [
            'id' => $request->id,
            'status' => 'rejected',
        ]);

        Mail::assertQueued(EstateAccessRequestDecisionMail::class);
    }

    public function test_estate_admin_cannot_review_access_requests(): void
    {
        $this->seed();

        $estateAdmin = User::query()->where('email', 'samuel@maplegrovepass.app')->firstOrFail();

        $this->actingAs($estateAdmin)
            ->get(route('app.platform.access-requests.index'))
            ->assertForbidden();
    }
}
