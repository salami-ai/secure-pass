<?php

namespace Tests\Feature;

use App\Models\Estate;
use App\Models\SubscriptionPayment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BillingSubscriptionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'billing.paystack.secret_key' => null,
            'billing.paystack.public_key' => null,
        ]);
    }

    public function test_approved_estate_gets_seven_day_trial(): void
    {
        $this->seed();

        $admin = User::query()->where('email', 'admin@securepass.app')->firstOrFail();

        $this->actingAs($admin)
            ->post(route('app.platform.access-requests.approve', \App\Models\EstateAccessRequest::create([
                'contact_name' => 'Trial Lead',
                'contact_email' => 'trial@lagoon.test',
                'contact_phone' => '+2348091112233',
                'estate_name' => 'Lagoon Court',
                'city' => 'Lagos',
                'state' => 'Lagos',
                'approximate_units' => 90,
                'requested_plan' => 'starter',
                'wants_sms_addon' => false,
                'status' => 'pending',
                'source' => 'contact',
            ])), [
                'subscription_plan' => 'starter',
                'billing_interval' => 'month',
                'max_units' => 80,
            ])
            ->assertRedirect();

        $estate = Estate::query()->where('name', 'Lagoon Court')->firstOrFail();

        $this->assertSame('trial', $estate->subscription_status);
        $this->assertNotNull($estate->trial_ends_at);
        $this->assertTrue($estate->trial_ends_at->between(now()->addDays(6), now()->addDays(8)));
    }

    public function test_estate_admin_can_complete_local_checkout_and_activate_subscription(): void
    {
        $this->seed();

        $estateAdmin = User::query()->where('email', 'samuel@maplegrovepass.app')->firstOrFail();
        $estate = $estateAdmin->estate;
        $this->assertSame('trial', $estate->subscription_status);

        $this->actingAs($estateAdmin)
            ->post(route('app.billing.checkout'), ['interval' => 'month'])
            ->assertRedirect();

        $payment = SubscriptionPayment::query()->where('estate_id', $estate->id)->latest('id')->firstOrFail();
        $this->assertSame('pending', $payment->status);
        $this->assertSame('local', $payment->provider);
        $this->assertSame(5_500_000, $payment->amount);

        $this->actingAs($estateAdmin)
            ->get(route('billing.callback', ['reference' => $payment->reference]))
            ->assertRedirect(route('app.billing.show'));

        $payment->refresh();
        $estate->refresh();

        $this->assertSame('success', $payment->status);
        $this->assertSame('active', $estate->subscription_status);
        $this->assertSame('month', $estate->billing_interval);
        $this->assertNotNull($estate->subscription_renews_at);
        $this->assertTrue($estate->subscription_renews_at->between(now()->addDays(25), now()->addDays(40)));
    }

    public function test_estate_admin_can_pay_annually_at_ten_percent_discount(): void
    {
        $this->seed();

        $estateAdmin = User::query()->where('email', 'samuel@maplegrovepass.app')->firstOrFail();

        $this->actingAs($estateAdmin)
            ->post(route('app.billing.checkout'), ['interval' => 'year'])
            ->assertRedirect();

        $payment = SubscriptionPayment::query()->where('estate_id', $estateAdmin->estate_id)->latest('id')->firstOrFail();
        $this->assertSame('year', $payment->interval);
        $this->assertSame(59_400_000, $payment->amount);

        $this->actingAs($estateAdmin)
            ->get(route('billing.callback', ['reference' => $payment->reference]))
            ->assertRedirect(route('app.billing.show'));

        $estate = $estateAdmin->estate->fresh();
        $this->assertSame('active', $estate->subscription_status);
        $this->assertSame('year', $estate->billing_interval);
        $this->assertTrue($estate->subscription_renews_at->between(now()->addMonths(11), now()->addMonths(13)));
    }

    public function test_estate_admin_sees_expiry_and_can_renew_active_subscription(): void
    {
        $this->seed();

        $estateAdmin = User::query()->where('email', 'samuel@maplegrovepass.app')->firstOrFail();
        $expiresAt = now()->addDays(12)->startOfSecond();

        $estateAdmin->estate->update([
            'subscription_status' => 'active',
            'billing_interval' => 'month',
            'subscription_renews_at' => $expiresAt,
        ]);

        $this->actingAs($estateAdmin)
            ->get(route('app.billing.show'))
            ->assertOk()
            ->assertSee('Expires '.$expiresAt->format('M j, Y'))
            ->assertSee('Renew monthly with Paystack')
            ->assertSee('Renew annually with Paystack');

        $this->actingAs($estateAdmin)
            ->post(route('app.billing.checkout'), ['interval' => 'month'])
            ->assertRedirect();

        $payment = SubscriptionPayment::query()->where('estate_id', $estateAdmin->estate_id)->latest('id')->firstOrFail();

        $this->actingAs($estateAdmin)
            ->get(route('billing.callback', ['reference' => $payment->reference]))
            ->assertRedirect(route('app.billing.show'));

        $renewed = $estateAdmin->estate->fresh();
        $this->assertSame('active', $renewed->subscription_status);
        $this->assertTrue(
            $renewed->subscription_renews_at->between($expiresAt->copy()->addMonth()->subDay(), $expiresAt->copy()->addMonth()->addDay())
        );
    }

    public function test_expired_paid_subscription_is_suspended_and_can_be_renewed(): void
    {
        $this->seed();

        $estate = Estate::query()->where('slug', 'maple-grove-estate')->firstOrFail();
        $estate->update([
            'subscription_status' => 'active',
            'subscription_renews_at' => now()->subDay(),
        ]);

        $this->artisan('subscriptions:expire-trials')
            ->assertSuccessful();

        $this->assertSame('suspended', $estate->fresh()->subscription_status);
    }

    public function test_expired_trial_blocks_dashboard_and_routes_estate_admin_to_billing(): void
    {
        $this->seed();

        $estateAdmin = User::query()->where('email', 'samuel@maplegrovepass.app')->firstOrFail();
        $estateAdmin->estate->update([
            'subscription_status' => 'trial',
            'trial_ends_at' => now()->subMinute(),
        ]);

        $this->actingAs($estateAdmin)
            ->get(route('app.dashboard'))
            ->assertRedirect(route('app.billing.show'));

        $estateAdmin->estate->refresh();
        $this->assertSame('suspended', $estateAdmin->estate->subscription_status);
    }

    public function test_expire_trials_command_suspends_overdue_estates(): void
    {
        $this->seed();

        $estate = Estate::query()->where('slug', 'maple-grove-estate')->firstOrFail();
        $estate->update([
            'subscription_status' => 'trial',
            'trial_ends_at' => now()->subDay(),
        ]);

        $this->artisan('subscriptions:expire-trials')
            ->assertSuccessful();

        $this->assertSame('suspended', $estate->fresh()->subscription_status);
    }

    public function test_paystack_webhook_activates_estate_with_valid_signature(): void
    {
        $this->seed();

        config([
            'billing.paystack.secret_key' => 'sk_test_secret',
            'billing.paystack.base_url' => 'https://api.paystack.co',
        ]);

        $estate = Estate::query()->where('slug', 'maple-grove-estate')->firstOrFail();
        $payment = SubscriptionPayment::create([
            'estate_id' => $estate->id,
            'initiated_by' => User::query()->where('email', 'samuel@maplegrovepass.app')->value('id'),
            'plan' => 'growth',
            'amount' => 5_500_000,
            'currency' => 'NGN',
            'status' => 'pending',
            'provider' => 'paystack',
            'reference' => 'sp_webhook_test_ref',
        ]);

        Http::fake([
            'api.paystack.co/transaction/verify/*' => Http::response([
                'status' => true,
                'message' => 'Verification successful',
                'data' => [
                    'id' => 9911,
                    'status' => 'success',
                    'amount' => 5_500_000,
                    'reference' => $payment->reference,
                    'customer' => ['customer_code' => 'CUS_test123'],
                ],
            ]),
        ]);

        $payload = json_encode([
            'event' => 'charge.success',
            'data' => [
                'reference' => $payment->reference,
                'status' => 'success',
                'amount' => 5_500_000,
            ],
        ], JSON_THROW_ON_ERROR);

        $signature = hash_hmac('sha512', $payload, 'sk_test_secret');

        $this->call(
            'POST',
            route('webhooks.paystack'),
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_X_PAYSTACK_SIGNATURE' => $signature,
            ],
            $payload
        )->assertOk();

        $this->assertSame('success', $payment->fresh()->status);
        $this->assertSame('active', $estate->fresh()->subscription_status);
        $this->assertSame('CUS_test123', $estate->fresh()->paystack_customer_code);
    }

    public function test_enterprise_estate_admin_sees_subscription_expiry(): void
    {
        $this->seed();

        $estateAdmin = User::query()->where('email', 'ops@oakviewsecurepass.app')->firstOrFail();
        $estate = $estateAdmin->estate;
        $expiresAt = $estate->subscription_renews_at;

        $this->assertSame('enterprise', $estate->subscription_plan);
        $this->assertSame('active', $estate->subscription_status);
        $this->assertNotNull($expiresAt);

        $expiryLabel = 'Expires '.$expiresAt->format('M j, Y');

        $this->actingAs($estateAdmin)
            ->get(route('app.dashboard'))
            ->assertOk()
            ->assertSee('Enterprise')
            ->assertSee($expiryLabel)
            ->assertDontSee('Pay monthly with Paystack');

        $this->actingAs($estateAdmin)
            ->get(route('app.billing.show'))
            ->assertOk()
            ->assertSee('Enterprise')
            ->assertSee($expiryLabel)
            ->assertSee('billed manually')
            ->assertDontSee('Custom/year')
            ->assertDontSee('Pay monthly with Paystack')
            ->assertDontSee('Renew monthly with Paystack');

        $this->actingAs($estateAdmin)
            ->get(route('app.estates.show', $estate))
            ->assertOk()
            ->assertSee($expiryLabel);

        $platformAdmin = User::query()->where('email', 'admin@securepass.app')->firstOrFail();

        $this->actingAs($platformAdmin)
            ->get(route('app.platform.subscriptions'))
            ->assertOk()
            ->assertSee('Oakview Residency')
            ->assertSee($expiryLabel);

        $this->actingAs($platformAdmin)
            ->get(route('app.platform.overview'))
            ->assertOk()
            ->assertSee($expiryLabel);
    }
}
