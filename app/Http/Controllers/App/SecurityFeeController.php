<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Estate;
use App\Models\SecurityFeeCharge;
use App\Models\SecurityFeePayment;
use App\Models\SecurityFeePlan;
use App\Models\User;
use App\Support\BillingPlans;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SecurityFeeController extends Controller
{
    public function index(Request $request): View
    {
        $estate = $this->managedEstate($request);
        $summary = $this->paymentSummary($estate, $request);
        $tab = $this->requestedTab($request);

        $plans = SecurityFeePlan::query()
            ->where('estate_id', $estate->id)
            ->latest()
            ->get();

        $charges = SecurityFeeCharge::query()
            ->where('estate_id', $estate->id)
            ->with(['resident', 'plan', 'pendingReviewPayment', 'successfulPayment']);

        $this->constrainToSummaryRange($charges, $summary['range'], $summary['month'], $summary['year']);

        $charges = $charges
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $pendingPayments = SecurityFeePayment::query()
            ->where('estate_id', $estate->id)
            ->where('provider', 'receipt')
            ->where('status', 'pending')
            ->with(['charge.resident', 'charge.plan', 'recorder'])
            ->latest()
            ->get();

        $receipts = SecurityFeePayment::query()
            ->where('estate_id', $estate->id)
            ->where('provider', 'receipt')
            ->with(['charge.resident'])
            ->latest()
            ->get();

        return view('app.security-fees.index', [
            'estate' => $estate,
            'plans' => $plans,
            'charges' => $charges,
            'pendingPayments' => $pendingPayments,
            'receipts' => $receipts,
            'levyPayers' => User::query()
                ->where('estate_id', $estate->id)
                ->liableForLevies()
                ->orderBy('name')
                ->get(['id', 'name', 'unit_number', 'role']),
            'paystackConfigured' => $estate->hasPaystackCredentials(),
            'summary' => $summary,
            'tab' => $tab,
            'filters' => [
                'status' => (string) $request->query('status', ''),
                'range' => $summary['range'],
                'month' => $summary['month'],
                'year' => $summary['year'],
            ],
        ]);
    }

    public function storePlan(Request $request): RedirectResponse
    {
        $estate = $this->managedEstate($request);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'amount_naira' => ['required', 'numeric', 'min:1'],
            'allow_online_payment' => ['sometimes', 'boolean'],
        ]);

        SecurityFeePlan::create([
            'estate_id' => $estate->id,
            'name' => $validated['name'],
            'amount' => (int) round(((float) $validated['amount_naira']) * 100),
            'currency' => BillingPlans::currency(),
            'interval' => 'month',
            'allow_online_payment' => $request->boolean('allow_online_payment'),
            'is_active' => true,
        ]);

        return redirect()
            ->route('app.security-fees.index', ['tab' => 'plans'])
            ->with('status', 'Security fee plan saved.');
    }

    public function generate(Request $request): RedirectResponse
    {
        $estate = $this->managedEstate($request);

        $validated = $request->validate([
            'security_fee_plan_id' => ['required', 'exists:security_fee_plans,id'],
            'period' => ['required', 'date_format:Y-m'],
        ]);

        $plan = SecurityFeePlan::query()
            ->where('estate_id', $estate->id)
            ->whereKey($validated['security_fee_plan_id'])
            ->firstOrFail();

        $residents = User::query()
            ->where('estate_id', $estate->id)
            ->liableForLevies()
            ->get();

        $created = 0;

        foreach ($residents as $resident) {
            $charge = SecurityFeeCharge::query()->firstOrCreate(
                [
                    'security_fee_plan_id' => $plan->id,
                    'user_id' => $resident->id,
                    'period' => $validated['period'],
                ],
                [
                    'estate_id' => $estate->id,
                    'amount' => $plan->amount,
                    'currency' => $plan->currency,
                    'status' => 'due',
                    'due_at' => \Illuminate\Support\Carbon::parse($validated['period'].'-01')->endOfMonth(),
                ]
            );

            if ($charge->wasRecentlyCreated) {
                $created++;
            }
        }

        $periodLabel = SecurityFeeCharge::formatPeriod($validated['period']);

        if ($created > 0) {
            $title = 'Levies generated';
            $message = $created === 1
                ? '1 security levy was created for '.$periodLabel.'.'
                : $created.' security levies were created for '.$periodLabel.'.';
        } else {
            $title = 'No new levies';
            $message = 'Every unit holder already has a security levy for '.$periodLabel.'.';
        }

        return redirect()
            ->route('app.security-fees.index', [
                'tab' => 'overview',
                'range' => 'month',
                'month' => $validated['period'],
            ])
            ->with('notice_title', $title)
            ->with('notice', $message);
    }

    public function recordAnnualPayment(Request $request): RedirectResponse
    {
        $estate = $this->managedEstate($request);

        $validated = $request->validate([
            'user_id' => ['required', 'exists:users,id'],
            'security_fee_plan_id' => ['required', 'exists:security_fee_plans,id'],
            'year' => ['required', 'integer', 'min:2020', 'max:2100'],
            'method' => ['required', 'in:cash,transfer,pos,other'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $payer = User::query()
            ->where('estate_id', $estate->id)
            ->whereKey($validated['user_id'])
            ->liableForLevies()
            ->firstOrFail();

        $plan = SecurityFeePlan::query()
            ->where('estate_id', $estate->id)
            ->whereKey($validated['security_fee_plan_id'])
            ->firstOrFail();

        $year = (int) $validated['year'];
        $settled = 0;
        $total = 0;
        $batch = 'annual_'.$year.'_'.now()->format('YmdHis');

        for ($month = 1; $month <= 12; $month++) {
            $period = sprintf('%04d-%02d', $year, $month);

            $charge = SecurityFeeCharge::query()->firstOrCreate(
                [
                    'security_fee_plan_id' => $plan->id,
                    'user_id' => $payer->id,
                    'period' => $period,
                ],
                [
                    'estate_id' => $estate->id,
                    'amount' => $plan->amount,
                    'currency' => $plan->currency,
                    'status' => 'due',
                    'due_at' => \Illuminate\Support\Carbon::createFromFormat('!Y-m', $period)->endOfMonth(),
                ]
            );

            if ($charge->status === 'paid') {
                continue;
            }

            $charge->load('pendingReviewPayment');
            $pending = $charge->pendingReviewPayment;

            if ($pending) {
                $pending->update([
                    'status' => 'success',
                    'method' => $validated['method'],
                    'paid_at' => now(),
                    'reviewed_by' => $request->user()->id,
                    'reviewed_at' => now(),
                    'rejection_reason' => null,
                    'notes' => trim(($pending->notes ? $pending->notes.' · ' : '').($validated['notes'] ?? 'Annual settlement '.$year)),
                    'meta' => array_merge($pending->meta ?? [], [
                        'annual_settlement' => true,
                        'annual_year' => $year,
                        'annual_batch' => $batch,
                    ]),
                ]);
            } else {
                SecurityFeePayment::create([
                    'estate_id' => $estate->id,
                    'security_fee_charge_id' => $charge->id,
                    'recorded_by' => $request->user()->id,
                    'amount' => $charge->amount,
                    'currency' => $charge->currency,
                    'method' => $validated['method'],
                    'status' => 'success',
                    'provider' => 'manual',
                    'notes' => $validated['notes'] ?? ('Annual settlement '.$year),
                    'paid_at' => now(),
                    'meta' => [
                        'annual_settlement' => true,
                        'annual_year' => $year,
                        'annual_batch' => $batch,
                    ],
                ]);
            }

            $charge->markPaid();
            $settled++;
            $total += (int) $charge->amount;
        }

        if ($settled === 0) {
            return redirect()
                ->route('app.security-fees.index', ['tab' => 'plans'])
                ->with('notice_title', 'Already settled')
                ->with('notice', $payer->name.' already has paid levies for every month in '.$year.'.');
        }

        return redirect()
            ->route('app.security-fees.index', [
                'tab' => 'overview',
                'range' => 'year',
                'year' => (string) $year,
            ])
            ->with('notice_title', 'Annual payment recorded')
            ->with(
                'notice',
                $settled.' month'.($settled === 1 ? '' : 's').' for '.$payer->name
                .' in '.$year.' marked paid via '.str($validated['method'])->headline()
                .' · '.BillingPlans::formatAmount($total, $plan->currency).'.'
            );
    }

    public function recordPayment(Request $request, SecurityFeeCharge $charge): RedirectResponse
    {
        $estate = $this->managedEstate($request);
        abort_unless((int) $charge->estate_id === (int) $estate->id, 403);
        abort_unless($charge->isDue(), 422, 'This charge is already settled.');

        $validated = $request->validate([
            'method' => ['required', 'in:cash,transfer,pos,other'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        SecurityFeePayment::create([
            'estate_id' => $estate->id,
            'security_fee_charge_id' => $charge->id,
            'recorded_by' => $request->user()->id,
            'amount' => $charge->amount,
            'currency' => $charge->currency,
            'method' => $validated['method'],
            'status' => 'success',
            'provider' => 'manual',
            'notes' => $validated['notes'] ?? null,
            'paid_at' => now(),
        ]);

        $charge->markPaid();

        return back()->with('status', 'Manual payment recorded for '.$charge->resident?->name.'.');
    }

    public function receipt(Request $request, SecurityFeePayment $payment)
    {
        $this->authorizePayment($request, $payment);
        abort_unless(filled($payment->receipt_path) && \Illuminate\Support\Facades\Storage::disk('local')->exists($payment->receipt_path), 404);

        return \Illuminate\Support\Facades\Storage::disk('local')->response($payment->receipt_path);
    }

    public function approvePayment(Request $request, SecurityFeePayment $payment): RedirectResponse
    {
        $this->authorizePayment($request, $payment);
        abort_unless($payment->isPendingReview(), 422, 'This payment is not waiting for approval.');

        $payment->update([
            'status' => 'success',
            'paid_at' => now(),
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
            'rejection_reason' => null,
        ]);

        $payment->charge->markPaid($payment->paid_at);

        return redirect()
            ->route('app.security-fees.index', ['tab' => 'pending'])
            ->with('status', 'Payment approved for '.$payment->charge->resident?->name.'.');
    }

    public function rejectPayment(Request $request, SecurityFeePayment $payment): RedirectResponse
    {
        $this->authorizePayment($request, $payment);
        abort_unless($payment->isPendingReview(), 422, 'This payment is not waiting for approval.');

        $validated = $request->validate([
            'rejection_reason' => ['nullable', 'string', 'max:500'],
        ]);

        $payment->update([
            'status' => 'rejected',
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
            'rejection_reason' => $validated['rejection_reason'] ?? null,
        ]);

        $payment->charge->reopen();

        return redirect()
            ->route('app.security-fees.index', ['tab' => 'pending'])
            ->with('status', 'Payment rejected. The resident can upload a new receipt.');
    }

    private function paymentSummary(Estate $estate, Request $request): array
    {
        $range = $request->string('range')->toString();
        if (! in_array($range, ['month', 'year', 'all'], true)) {
            $range = 'month';
        }

        $month = $request->string('month')->toString();
        if (! preg_match('/^\d{4}-\d{2}$/', $month)) {
            $month = now()->format('Y-m');
        }

        $year = $request->string('year')->toString();
        if (! preg_match('/^\d{4}$/', $year)) {
            $year = now()->format('Y');
        }

        $charges = SecurityFeeCharge::query()->where('estate_id', $estate->id);
        $this->constrainToSummaryRange($charges, $range, $month, $year);

        $totals = (clone $charges)
            ->selectRaw('status, COUNT(*) as charges_count, COALESCE(SUM(amount), 0) as total')
            ->groupBy('status')
            ->get()
            ->keyBy('status');

        $amount = fn (string $status): int => (int) ($totals[$status]->total ?? 0);
        $count = fn (string $status): int => (int) ($totals[$status]->charges_count ?? 0);

        $expected = $amount('due') + $amount('pending_review') + $amount('paid');
        $received = $amount('paid');
        $pending = $amount('pending_review');
        $unpaid = $amount('due');

        $years = SecurityFeeCharge::query()
            ->where('estate_id', $estate->id)
            ->pluck('period')
            ->map(fn ($period) => substr((string) $period, 0, 4))
            ->filter()
            ->unique()
            ->push(now()->format('Y'))
            ->sortDesc()
            ->values();

        $label = match ($range) {
            'month' => \Illuminate\Support\Carbon::createFromFormat('Y-m', $month)->format('F Y'),
            'year' => $year,
            default => 'All periods',
        };

        return [
            'range' => $range,
            'month' => $month,
            'year' => $year,
            'years' => $years,
            'label' => $label,
            'currency' => BillingPlans::currency(),
            'expected' => $expected,
            'received' => $received,
            'pending' => $pending,
            'unpaid' => $unpaid,
            'expected_count' => $count('due') + $count('pending_review') + $count('paid'),
            'received_count' => $count('paid'),
            'pending_count' => $count('pending_review'),
            'unpaid_count' => $count('due'),
            'collection_rate' => $expected > 0 ? (int) round(($received / $expected) * 100) : 0,
        ];
    }

    private function requestedTab(Request $request): string
    {
        $tab = $request->string('tab')->toString();

        return in_array($tab, ['overview', 'pending', 'plans'], true) ? $tab : 'overview';
    }

    private function constrainToSummaryRange($query, string $range, string $month, string $year): void
    {
        $query
            ->when($range === 'month', fn ($scoped) => $scoped->where('period', $month))
            ->when($range === 'year', fn ($scoped) => $scoped->where('period', 'like', $year.'-%'));
    }

    private function authorizePayment(Request $request, SecurityFeePayment $payment): void
    {
        $estate = $this->managedEstate($request);
        abort_unless((int) $payment->estate_id === (int) $estate->id, 403);
    }

    private function managedEstate(Request $request): Estate
    {
        $user = $request->user();
        abort_unless($user?->isEstateAdmin() && $user->estate_id, 403);

        return $user->estate;
    }
}
