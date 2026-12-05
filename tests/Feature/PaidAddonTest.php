<?php

namespace Tests\Feature;

use App\Models\Election;
use App\Models\Estate;
use App\Models\SecurityFeeCharge;
use App\Models\SecurityFeePayment;
use App\Models\SmsCampaign;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaidAddonTest extends TestCase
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

    public function test_pricing_lists_paid_addons(): void
    {
        $this->get(route('pricing'))
            ->assertOk()
            ->assertSee('EXCO election portal')
            ->assertSee('Bulk SMS')
            ->assertSee('Security fee management');
    }

    public function test_add_ons_are_blocked_until_platform_enables_them(): void
    {
        $this->seed();

        $estateAdmin = User::query()->where('email', 'samuel@maplegrovepass.app')->firstOrFail();

        $this->actingAs($estateAdmin)
            ->get(route('app.elections.index'))
            ->assertForbidden();

        $this->actingAs($estateAdmin)
            ->get(route('app.sms-campaigns.index'))
            ->assertForbidden();

        $this->actingAs($estateAdmin)
            ->get(route('app.security-fees.index'))
            ->assertForbidden();
    }

    public function test_platform_admin_can_enable_paid_addons(): void
    {
        $this->seed();

        $admin = User::query()->where('email', 'admin@securepass.app')->firstOrFail();
        $estate = Estate::query()->where('name', 'Maple Grove Estate')->firstOrFail();

        $this->actingAs($admin)
            ->put(route('app.platform.subscriptions.update', $estate), [
                'subscription_plan' => 'growth',
                'billing_interval' => 'month',
                'subscription_status' => 'trial',
                'max_units' => 180,
                'sms_billing_status' => 'disabled',
                'elections_enabled' => '1',
                'bulk_sms_enabled' => '1',
                'security_fees_enabled' => '1',
            ])
            ->assertRedirect();

        $estate->refresh();
        $this->assertTrue($estate->hasAddon('elections'));
        $this->assertTrue($estate->hasAddon('bulk_sms'));
        $this->assertTrue($estate->hasAddon('security_fees'));
    }

    public function test_resident_can_vote_in_an_open_exco_election(): void
    {
        $this->seed();

        $resident = User::query()->where('email', 'ada@oakviewsecurepass.app')->firstOrFail();
        $election = Election::query()->where('title', '2026 EXCO Election')->firstOrFail();
        $election->load('positions.candidates');

        $choices = [];
        foreach ($election->positions as $position) {
            $choices[$position->id] = $position->candidates->first()->id;
        }

        $this->actingAs($resident)
            ->get(route('resident.elections.show', $election))
            ->assertOk()
            ->assertSee('Chairman');

        $this->actingAs($resident)
            ->post(route('resident.elections.vote', $election), [
                'choices' => $choices,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('election_votes', [
            'election_id' => $election->id,
            'voter_user_id' => $resident->id,
        ]);
    }

    public function test_estate_admin_can_send_a_bulk_sms_campaign(): void
    {
        $this->seed();

        $admin = User::query()->where('email', 'ops@oakviewsecurepass.app')->firstOrFail();

        $this->actingAs($admin)
            ->post(route('app.sms-campaigns.store'), [
                'title' => 'Generator notice',
                'body' => 'Power will be off from 2pm to 4pm.',
                'audience' => 'residents',
            ])
            ->assertRedirect();

        $campaign = SmsCampaign::query()->where('title', 'Generator notice')->firstOrFail();
        $this->assertSame('sent', $campaign->status);
        $this->assertSame(2, $campaign->sent_count);
        $this->assertSame(0, $campaign->failed_count);
    }

    public function test_security_fees_support_office_payment_and_receipt_approval(): void
    {
        $this->seed();

        $admin = User::query()->where('email', 'ops@oakviewsecurepass.app')->firstOrFail();
        $resident = User::query()->where('email', 'ada@oakviewsecurepass.app')->firstOrFail();
        $adaCharge = SecurityFeeCharge::query()->where('user_id', $resident->id)->firstOrFail();
        $chidi = User::query()->where('email', 'chidi@oakviewsecurepass.app')->firstOrFail();
        $chidiCharge = SecurityFeeCharge::query()->where('user_id', $chidi->id)->firstOrFail();

        $this->actingAs($admin)
            ->post(route('app.security-fees.payments.store', $adaCharge), [
                'method' => 'cash',
                'notes' => 'Paid at the office',
            ])
            ->assertRedirect();

        $this->assertSame('paid', $adaCharge->fresh()->status);

        $this->actingAs($admin)
            ->get(route('app.security-fees.index', ['tab' => 'overview']))
            ->assertOk()
            ->assertSee('Method')
            ->assertSee('Cash');

        $this->actingAs($chidi)
            ->get(route('resident.security-fees.index'))
            ->assertOk()
            ->assertSee('Manual Payment')
            ->assertDontSee('Pay online');

        \Illuminate\Support\Facades\Storage::fake('local');

        $this->actingAs($chidi)
            ->post(route('resident.security-fees.receipt', $chidiCharge), [
                'method' => 'transfer',
                'notes' => 'GTBank 8891',
                'receipt' => \Illuminate\Http\UploadedFile::fake()->image('teller.jpg'),
            ])
            ->assertRedirect();

        $chidiCharge->refresh();
        $this->assertSame('pending_review', $chidiCharge->status);

        $payment = SecurityFeePayment::query()
            ->where('security_fee_charge_id', $chidiCharge->id)
            ->where('provider', 'receipt')
            ->firstOrFail();

        $this->actingAs($admin)
            ->get(route('app.security-fees.index', ['tab' => 'pending']))
            ->assertOk()
            ->assertSee('Pending payment approval')
            ->assertSee('Chidi Okonkwo')
            ->assertSee('View receipt');

        $this->actingAs($admin)
            ->post(route('app.security-fees.payments.approve', $payment))
            ->assertRedirect();

        $this->assertSame('paid', $chidiCharge->fresh()->status);
        $this->assertSame('success', $payment->fresh()->status);
    }

    public function test_estate_admin_can_filter_payment_summary_by_month_year_and_all(): void
    {
        $this->seed();

        $admin = User::query()->where('email', 'ops@oakviewsecurepass.app')->firstOrFail();
        $ada = User::query()->where('email', 'ada@oakviewsecurepass.app')->firstOrFail();
        $chidi = User::query()->where('email', 'chidi@oakviewsecurepass.app')->firstOrFail();
        $adaCharge = SecurityFeeCharge::query()->where('user_id', $ada->id)->firstOrFail();
        $otherMonth = now()->month === 1 ? now()->addMonth() : now()->subMonth();
        $previousPeriod = $otherMonth->format('Y-m');

        SecurityFeeCharge::create([
            'estate_id' => $ada->estate_id,
            'security_fee_plan_id' => $adaCharge->security_fee_plan_id,
            'user_id' => $ada->id,
            'period' => $previousPeriod,
            'amount' => 2_000_000,
            'currency' => 'NGN',
            'status' => 'paid',
            'paid_at' => now()->subMonth(),
        ]);

        $this->actingAs($admin)
            ->post(route('app.security-fees.payments.store', $adaCharge), [
                'method' => 'cash',
            ])
            ->assertRedirect();

        \Illuminate\Support\Facades\Storage::fake('local');

        $this->actingAs($chidi)
            ->post(route('resident.security-fees.receipt', SecurityFeeCharge::query()->where('user_id', $chidi->id)->firstOrFail()), [
                'method' => 'transfer',
                'notes' => 'GTBank 8891',
                'receipt' => \Illuminate\Http\UploadedFile::fake()->image('teller.jpg'),
            ])
            ->assertRedirect();

        $this->actingAs($admin)
            ->get(route('app.security-fees.index', [
                'range' => 'month',
                'month' => now()->format('Y-m'),
            ]))
            ->assertOk()
            ->assertSee('Payment summary')
            ->assertSee(now()->format('F Y'))
            ->assertSee('₦45,000')
            ->assertSee('₦15,000')
            ->assertSee('1 awaiting approval')
            ->assertSee('1 paid')
            ->assertSee('Chidi Okonkwo')
            ->assertDontSee('₦65,000');

        $this->actingAs($admin)
            ->get(route('app.security-fees.index', [
                'tab' => 'pending',
                'range' => 'month',
                'month' => now()->format('Y-m'),
            ]))
            ->assertOk()
            ->assertSee('Awaiting approval');

        $this->actingAs($admin)
            ->get(route('app.security-fees.index', [
                'range' => 'year',
                'year' => now()->format('Y'),
            ]))
            ->assertOk()
            ->assertSee('₦65,000')
            ->assertSee('2 paid');

        $this->actingAs($admin)
            ->get(route('app.security-fees.index', ['range' => 'all']))
            ->assertOk()
            ->assertSee('All periods')
            ->assertSee('₦65,000');
    }

    public function test_security_fees_page_uses_tabs_for_overview_receipts_and_plans(): void
    {
        $this->seed();

        $admin = User::query()->where('email', 'ops@oakviewsecurepass.app')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('app.security-fees.index'))
            ->assertOk()
            ->assertSee('Overview')
            ->assertSee('Pending receipts')
            ->assertSee('Plans')
            ->assertSee('Payment summary')
            ->assertSee('Residents')
            ->assertDontSee('New levy plan')
            ->assertDontSee('Pending payment approval');

        $this->actingAs($admin)
            ->get(route('app.security-fees.index', ['tab' => 'plans']))
            ->assertOk()
            ->assertSee('New levy plan')
            ->assertSee('Generate period charges')
            ->assertDontSee('Payment summary');
    }

    public function test_estate_admin_who_occupies_a_unit_is_billed_and_can_pay_their_levy(): void
    {
        $this->seed();

        $admin = User::query()->where('email', 'ops@oakviewsecurepass.app')->firstOrFail();
        $this->assertTrue($admin->isLiableForLevies());

        $this->actingAs($admin)
            ->get(route('resident.security-fees.index'))
            ->assertOk()
            ->assertSee('My security fees');

        $nextPeriod = now()->addMonth()->format('Y-m');

        $this->actingAs($admin)
            ->post(route('app.security-fees.generate'), [
                'security_fee_plan_id' => \App\Models\SecurityFeePlan::query()->where('estate_id', $admin->estate_id)->value('id'),
                'period' => $nextPeriod,
            ])
            ->assertRedirect(route('app.security-fees.index', [
                'tab' => 'overview',
                'range' => 'month',
                'month' => $nextPeriod,
            ]))
            ->assertSessionHas('notice_title', 'Levies generated')
            ->assertSessionHas('notice');

        $this->actingAs($admin)
            ->get(route('app.security-fees.index', [
                'tab' => 'overview',
                'range' => 'month',
                'month' => $nextPeriod,
            ]))
            ->assertOk()
            ->assertSee('Levies generated')
            ->assertSee(\App\Models\SecurityFeeCharge::formatPeriod($nextPeriod));

        $this->assertSame(3, SecurityFeeCharge::query()->where('period', $nextPeriod)->count());
        $this->assertTrue(
            SecurityFeeCharge::query()
                ->where('user_id', $admin->id)
                ->where('period', $nextPeriod)
                ->exists()
        );
    }

    public function test_estate_admin_can_record_annual_security_fee_payment(): void
    {
        $this->seed();

        $admin = User::query()->where('email', 'ops@oakviewsecurepass.app')->firstOrFail();
        $ada = User::query()->where('email', 'ada@oakviewsecurepass.app')->firstOrFail();
        $planId = \App\Models\SecurityFeePlan::query()->where('estate_id', $admin->estate_id)->value('id');
        $year = (int) now()->format('Y');

        $this->actingAs($admin)
            ->post(route('app.security-fees.annual-payments.store'), [
                'user_id' => $ada->id,
                'security_fee_plan_id' => $planId,
                'year' => $year,
                'method' => 'transfer',
                'notes' => 'Full year GTBank',
            ])
            ->assertRedirect(route('app.security-fees.index', [
                'tab' => 'overview',
                'range' => 'year',
                'year' => (string) $year,
            ]))
            ->assertSessionHas('notice_title', 'Annual payment recorded');

        $this->assertSame(12, SecurityFeeCharge::query()
            ->where('user_id', $ada->id)
            ->where('period', 'like', $year.'-%')
            ->where('status', 'paid')
            ->count());

        $this->assertTrue(SecurityFeePayment::query()
            ->where('method', 'transfer')
            ->where('meta->annual_settlement', true)
            ->exists());

        $this->actingAs($admin)
            ->get(route('app.users.index'))
            ->assertOk()
            ->assertSee('Cleared');
    }

    public function test_pay_online_requires_estate_paystack_and_plan_flag(): void
    {
        $this->seed();

        $chidi = User::query()->where('email', 'chidi@oakviewsecurepass.app')->firstOrFail();
        $estate = $chidi->estate;
        $charge = SecurityFeeCharge::query()->where('user_id', $chidi->id)->firstOrFail();

        config([
            'billing.paystack.secret_key' => 'sk_test_platform',
            'billing.paystack.base_url' => 'https://api.paystack.co',
        ]);

        $this->actingAs($chidi)
            ->get(route('resident.security-fees.index'))
            ->assertOk()
            ->assertDontSee('Pay online');

        $this->actingAs($chidi)
            ->post(route('resident.security-fees.checkout', $charge))
            ->assertRedirect()
            ->assertSessionHas('error');

        $estate->update([
            'paystack_public_key' => 'pk_test_oakview',
            'paystack_secret_key' => 'sk_test_oakview',
        ]);

        $charge->plan->update(['allow_online_payment' => false]);

        $this->actingAs($chidi)
            ->get(route('resident.security-fees.index'))
            ->assertOk()
            ->assertDontSee('Pay online');

        $charge->plan->update(['allow_online_payment' => true]);

        \Illuminate\Support\Facades\Http::fake([
            'api.paystack.co/transaction/initialize' => \Illuminate\Support\Facades\Http::response([
                'status' => true,
                'data' => [
                    'authorization_url' => 'https://checkout.paystack.com/testcode',
                    'access_code' => 'testcode',
                    'reference' => 'ignored',
                ],
            ]),
            'api.paystack.co/transaction/verify/*' => \Illuminate\Support\Facades\Http::response([
                'status' => true,
                'data' => [
                    'id' => 8801,
                    'status' => 'success',
                    'amount' => $charge->amount,
                    'metadata' => ['estate_id' => $estate->id],
                    'customer' => ['customer_code' => 'CUS_fee'],
                ],
            ]),
        ]);

        $this->actingAs($chidi)
            ->get(route('resident.security-fees.index'))
            ->assertOk()
            ->assertSee('Pay online');

        $this->actingAs($chidi)
            ->post(route('resident.security-fees.checkout', $charge))
            ->assertRedirect('https://checkout.paystack.com/testcode');

        \Illuminate\Support\Facades\Http::assertSent(function (\Illuminate\Http\Client\Request $request) {
            return str_contains($request->url(), '/transaction/initialize')
                && $request->hasHeader('Authorization', 'Bearer sk_test_oakview');
        });

        $payment = SecurityFeePayment::query()
            ->where('security_fee_charge_id', $charge->id)
            ->where('provider', 'paystack')
            ->latest('id')
            ->firstOrFail();

        $this->actingAs($chidi)
            ->get(route('fees.callback', ['reference' => $payment->reference]))
            ->assertRedirect(route('resident.security-fees.index'))
            ->assertSessionHas('status');

        $this->assertSame('success', $payment->fresh()->status);
        $this->assertSame('paid', $charge->fresh()->status);
        $this->assertNull($estate->fresh()->paystack_customer_code);
    }

    public function test_pay_online_shows_friendly_error_when_paystack_is_unreachable(): void
    {
        $this->seed();

        $chidi = User::query()->where('email', 'chidi@oakviewsecurepass.app')->firstOrFail();
        $estate = $chidi->estate;
        $charge = SecurityFeeCharge::query()->where('user_id', $chidi->id)->firstOrFail();

        $estate->update([
            'paystack_public_key' => 'pk_test_oakview',
            'paystack_secret_key' => 'sk_test_oakview',
        ]);
        $charge->plan->update(['allow_online_payment' => true]);

        \Illuminate\Support\Facades\Http::fake(function () {
            throw new \Illuminate\Http\Client\ConnectionException('Connection timed out after 10001 milliseconds');
        });

        $this->actingAs($chidi)
            ->post(route('resident.security-fees.checkout', $charge))
            ->assertRedirect()
            ->assertSessionHas('error', 'Could not reach Paystack right now. Check your internet connection and try again, or use Manual Payment.');

        $this->assertSame('failed', SecurityFeePayment::query()
            ->where('security_fee_charge_id', $charge->id)
            ->where('provider', 'paystack')
            ->latest('id')
            ->value('status'));
    }

    public function test_estate_admin_can_save_paystack_credentials(): void
    {
        $this->seed();

        $admin = User::query()->where('email', 'ops@oakviewsecurepass.app')->firstOrFail();
        $estate = $admin->estate;

        $this->actingAs($admin)
            ->put(route('app.estates.update', $estate), [
                'name' => $estate->name,
                'city' => $estate->city,
                'state' => $estate->state,
                'contact_phone' => $estate->contact_phone,
                'contact_email' => $estate->contact_email,
                'default_otp_channel' => $estate->default_otp_channel,
                'whatsapp_enabled' => $estate->whatsapp_enabled ? '1' : '0',
                'allow_resident_whatsapp_share' => $estate->allow_resident_whatsapp_share ? '1' : '0',
                'sms_enabled' => $estate->sms_enabled ? '1' : '0',
                'paystack_public_key' => 'pk_test_oakview',
                'paystack_secret_key' => 'sk_test_oakview',
            ])
            ->assertRedirect(route('app.estates.show', $estate));

        $estate->refresh();

        $this->assertTrue($estate->hasPaystackCredentials());
        $this->assertSame('pk_test_oakview', $estate->paystack_public_key);
        $this->assertSame('sk_test_oakview', $estate->paystack_secret_key);

        $this->actingAs($admin)
            ->put(route('app.estates.update', $estate), [
                'name' => $estate->name,
                'city' => $estate->city,
                'state' => $estate->state,
                'contact_phone' => $estate->contact_phone,
                'contact_email' => $estate->contact_email,
                'default_otp_channel' => $estate->default_otp_channel,
                'paystack_public_key' => 'pk_test_oakview_updated',
                'paystack_secret_key' => '',
            ])
            ->assertRedirect(route('app.estates.show', $estate));

        $estate->refresh();

        $this->assertSame('pk_test_oakview_updated', $estate->paystack_public_key);
        $this->assertSame('sk_test_oakview', $estate->paystack_secret_key);
        $this->assertFalse(str_starts_with((string) $estate->getRawOriginal('paystack_secret_key'), 'sk_'));
    }

    public function test_plaintext_estate_paystack_secret_does_not_break_resident_fees(): void
    {
        $this->seed();

        $chidi = User::query()->where('email', 'chidi@oakviewsecurepass.app')->firstOrFail();
        $estate = $chidi->estate;

        \Illuminate\Support\Facades\DB::table('estates')->where('id', $estate->id)->update([
            'paystack_public_key' => 'pk_test_oakview',
            'paystack_secret_key' => 'sk_test_plaintext',
        ]);

        $estate->refresh();

        $this->assertTrue($estate->hasPaystackCredentials());
        $this->assertSame('sk_test_plaintext', $estate->paystack_secret_key);

        $this->actingAs($chidi)
            ->get(route('resident.security-fees.index'))
            ->assertOk()
            ->assertSee('Pay online');
    }

    public function test_fee_webhook_verifies_with_estate_secret(): void
    {
        $this->seed();

        config(['billing.paystack.base_url' => 'https://api.paystack.co']);

        $chidi = User::query()->where('email', 'chidi@oakviewsecurepass.app')->firstOrFail();
        $estate = $chidi->estate;
        $estate->update([
            'paystack_public_key' => 'pk_test_oakview',
            'paystack_secret_key' => 'sk_test_oakview',
        ]);
        $charge = SecurityFeeCharge::query()->where('user_id', $chidi->id)->firstOrFail();

        $payment = SecurityFeePayment::create([
            'estate_id' => $estate->id,
            'security_fee_charge_id' => $charge->id,
            'recorded_by' => $chidi->id,
            'amount' => $charge->amount,
            'currency' => $charge->currency,
            'method' => 'online',
            'status' => 'pending',
            'provider' => 'paystack',
            'reference' => 'spf_webhook_test_ref',
        ]);

        \Illuminate\Support\Facades\Http::fake([
            'api.paystack.co/transaction/verify/*' => \Illuminate\Support\Facades\Http::response([
                'status' => true,
                'data' => [
                    'id' => 8802,
                    'status' => 'success',
                    'amount' => $charge->amount,
                    'metadata' => ['estate_id' => $estate->id],
                ],
            ]),
        ]);

        $payload = json_encode([
            'event' => 'charge.success',
            'data' => [
                'reference' => $payment->reference,
                'status' => 'success',
                'amount' => $charge->amount,
            ],
        ], JSON_THROW_ON_ERROR);

        $this->call(
            'POST',
            route('webhooks.paystack'),
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_X_PAYSTACK_SIGNATURE' => hash_hmac('sha512', $payload, 'sk_test_platform'),
            ],
            $payload
        )->assertUnauthorized();

        $this->call(
            'POST',
            route('webhooks.paystack'),
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_X_PAYSTACK_SIGNATURE' => hash_hmac('sha512', $payload, 'sk_test_oakview'),
            ],
            $payload
        )->assertOk();

        $this->assertSame('success', $payment->fresh()->status);
        $this->assertSame('paid', $charge->fresh()->status);
    }
}
