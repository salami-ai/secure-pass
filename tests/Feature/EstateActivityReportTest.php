<?php

namespace Tests\Feature;

use App\Models\EstateActivityReport;
use App\Models\SecurityFeeCharge;
use App\Models\SecurityFeePayment;
use App\Models\SecurityFeePlan;
use App\Models\User;
use App\Models\VisitorPass;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EstateActivityReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_estate_admin_can_preview_and_export_pdf_report(): void
    {
        $this->seed();

        $admin = User::query()->where('email', 'ops@oakviewsecurepass.app')->firstOrFail();
        $estate = $admin->estate;
        $resident = User::query()->where('email', 'ada@oakviewsecurepass.app')->firstOrFail();

        VisitorPass::create([
            'estate_id' => $estate->id,
            'host_user_id' => $resident->id,
            'visitor_name' => 'Report Guest',
            'visitor_phone' => '08011112222',
            'visit_purpose' => 'Delivery',
            'entry_method' => 'walk_in',
            'status' => 'approved',
            'scheduled_for' => now(),
            'expires_at' => now()->addHours(6),
        ]);

        $plan = SecurityFeePlan::query()->where('estate_id', $estate->id)->firstOrFail();
        $charge = SecurityFeeCharge::query()
            ->where('estate_id', $estate->id)
            ->where('user_id', $resident->id)
            ->where('period', now()->format('Y-m'))
            ->first();

        if (! $charge) {
            $charge = SecurityFeeCharge::create([
                'estate_id' => $estate->id,
                'security_fee_plan_id' => $plan->id,
                'user_id' => $resident->id,
                'period' => now()->format('Y-m'),
                'amount' => 1500000,
                'currency' => 'NGN',
                'status' => 'paid',
                'due_at' => now()->endOfMonth(),
                'paid_at' => now(),
            ]);
        } else {
            $charge->forceFill([
                'status' => 'paid',
                'paid_at' => now(),
            ])->save();
        }

        SecurityFeePayment::create([
            'estate_id' => $estate->id,
            'security_fee_charge_id' => $charge->id,
            'recorded_by' => $admin->id,
            'amount' => (int) $charge->amount,
            'currency' => $charge->currency ?: 'NGN',
            'method' => 'transfer',
            'status' => 'success',
            'provider' => 'manual',
            'paid_at' => now(),
        ]);

        $this->actingAs($admin)
            ->get(route('app.reports.index', [
                'date_from' => now()->startOfMonth()->toDateString(),
                'date_to' => now()->toDateString(),
                'include_visitor_passes' => '1',
                'include_levy_payments' => '1',
            ]))
            ->assertOk()
            ->assertSee('Report Guest')
            ->assertSee('Activity reports');

        $export = $this->actingAs($admin)
            ->get(route('app.reports.export', [
                'date_from' => now()->startOfMonth()->toDateString(),
                'date_to' => now()->toDateString(),
                'include_visitor_passes' => '1',
                'include_levy_payments' => '1',
            ]));

        $export->assertOk();
        $this->assertSame('application/pdf', $export->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF', $export->getContent());
        $this->assertStringNotContainsString('Report Guest', $export->getContent());
        $this->assertStringContainsString('Visitor pass activity', $export->getContent());
    }

    public function test_estate_admin_can_share_report_with_residents(): void
    {
        $this->seed();

        $admin = User::query()->where('email', 'ops@oakviewsecurepass.app')->firstOrFail();
        $resident = User::query()->where('email', 'ada@oakviewsecurepass.app')->firstOrFail();

        VisitorPass::create([
            'estate_id' => $admin->estate_id,
            'host_user_id' => $resident->id,
            'visitor_name' => 'Shared Guest',
            'visitor_phone' => '08033334444',
            'visit_purpose' => 'Visit',
            'entry_method' => 'walk_in',
            'status' => 'approved',
            'scheduled_for' => now(),
            'expires_at' => now()->addHours(4),
        ]);

        $response = $this->actingAs($admin)
            ->post(route('app.reports.share'), [
                'title' => 'August estate report',
                'date_from' => now()->startOfMonth()->toDateString(),
                'date_to' => now()->toDateString(),
                'include_visitor_passes' => '1',
                'include_levy_payments' => '0',
            ]);

        $response->assertRedirect();
        $this->assertNotEmpty(session('share_url'));

        $report = EstateActivityReport::query()->firstOrFail();
        $this->assertTrue($report->isShared());
        $this->assertSame('August estate report', $report->title);
        $this->assertSame([], $report->snapshot['visitor_passes'] ?? null);
        $this->assertGreaterThan(0, $report->summary['visitor_pass_count'] ?? 0);
        $this->assertArrayHasKey('Approved', $report->summary['visitor_by_status'] ?? []);

        $this->get(route('reports.shared.show', $report->share_token))
            ->assertOk()
            ->assertDontSee('Shared Guest')
            ->assertSee('Visitor pass activity')
            ->assertSee('omitted for privacy')
            ->assertSee('Download PDF');

        $pdf = $this->get(route('reports.shared.pdf', $report->share_token));
        $pdf->assertOk();
        $this->assertStringStartsWith('%PDF', $pdf->getContent());
        $this->assertStringNotContainsString('Shared Guest', $pdf->getContent());
        $this->assertStringContainsString('Visitor pass activity', $pdf->getContent());
        $this->assertStringContainsString('Approved', $pdf->getContent());
    }

    public function test_non_admins_cannot_access_report_builder(): void
    {
        $this->seed();

        $resident = User::query()->where('email', 'ada@oakviewsecurepass.app')->firstOrFail();
        $guard = User::query()->where('email', 'gate@oakviewsecurepass.app')->firstOrFail();

        $this->actingAs($resident)
            ->get(route('app.reports.index'))
            ->assertForbidden();

        $this->actingAs($guard)
            ->get(route('app.reports.export'))
            ->assertForbidden();
    }

    public function test_maple_grove_reports_omit_levy_section_without_addon(): void
    {
        $this->seed();

        $admin = User::query()->where('email', 'samuel@maplegrovepass.app')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('app.reports.index'))
            ->assertOk()
            ->assertDontSee('Levy payments');
    }
}
