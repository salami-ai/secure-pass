@extends('layouts.admin')

@section('title', 'Security fees — Secure Pass')
@section('heading', 'Security fees')

@php
    $tabQuery = array_filter([
        'range' => $filters['range'],
        'month' => $filters['range'] === 'month' ? $filters['month'] : null,
        'year' => $filters['range'] === 'year' ? $filters['year'] : null,
        'status' => $filters['status'] !== '' ? $filters['status'] : null,
    ]);
@endphp

@section('content')
    <nav class="admin-tabs" aria-label="Security fee sections">
        <a href="{{ route('app.security-fees.index', $tabQuery + ['tab' => 'overview']) }}" class="admin-tabs__tab {{ $tab === 'overview' ? 'is-active' : '' }}">
            Overview
        </a>
        <a href="{{ route('app.security-fees.index', $tabQuery + ['tab' => 'pending']) }}" class="admin-tabs__tab {{ $tab === 'pending' ? 'is-active' : '' }}">
            Pending receipts
            @if ($pendingPayments->isNotEmpty())
                <span class="admin-tabs__count">{{ $pendingPayments->count() }}</span>
            @endif
        </a>
        <a href="{{ route('app.security-fees.index', $tabQuery + ['tab' => 'plans']) }}" class="admin-tabs__tab {{ $tab === 'plans' ? 'is-active' : '' }}">
            Plans
        </a>
    </nav>

    @if ($tab === 'overview')
        <section class="glass-card mb-6 p-5">
            <div class="payment-summary__header">
                <div>
                    <h2 class="section-heading">Payment summary</h2>
                    <p class="mt-1 text-sm text-slate-400">{{ $summary['label'] }} • Collection {{ $summary['collection_rate'] }}%</p>
                </div>
                <form method="GET" action="{{ route('app.security-fees.index') }}" class="contact-form admin-filters">
                    <input type="hidden" name="tab" value="overview">
                    <label>
                        <span>Range</span>
                        <select name="range">
                            <option value="month" @selected($summary['range'] === 'month')>Month</option>
                            <option value="year" @selected($summary['range'] === 'year')>Year</option>
                            <option value="all" @selected($summary['range'] === 'all')>All</option>
                        </select>
                    </label>
                    @if ($summary['range'] === 'month')
                        <label>
                            <span>Month</span>
                            <input type="month" name="month" value="{{ $summary['month'] }}">
                        </label>
                    @elseif ($summary['range'] === 'year')
                        <label>
                            <span>Year</span>
                            <select name="year">
                                @foreach ($summary['years'] as $year)
                                    <option value="{{ $year }}" @selected($summary['year'] === (string) $year)>{{ $year }}</option>
                                @endforeach
                            </select>
                        </label>
                    @endif
                    <label>
                        <span>Status</span>
                        <select name="status">
                            <option value="">All statuses</option>
                            @foreach (['due', 'pending_review', 'paid'] as $status)
                                <option value="{{ $status }}" @selected($filters['status'] === $status)>{{ str($status)->replace('_', ' ')->headline() }}</option>
                            @endforeach
                        </select>
                    </label>
                    <div class="admin-filters__actions">
                        <button type="submit" class="btn-primary">Apply</button>
                        <a href="{{ route('app.security-fees.index', ['tab' => 'overview']) }}" class="btn-secondary">Reset</a>
                    </div>
                </form>
            </div>

            <section class="admin-stats">
                <article class="metric-tile">
                    <p class="text-sm text-slate-400">Expected</p>
                    <p class="mt-2 text-2xl font-semibold text-white">{{ \App\Support\BillingPlans::formatAmount($summary['expected'], $summary['currency']) }}</p>
                    <p class="mt-1 text-xs text-slate-500">{{ $summary['expected_count'] }} levies</p>
                </article>
                <article class="metric-tile">
                    <p class="text-sm text-slate-400">Received</p>
                    <p class="mt-2 text-2xl font-semibold text-white">{{ \App\Support\BillingPlans::formatAmount($summary['received'], $summary['currency']) }}</p>
                    <p class="mt-1 text-xs text-slate-500">{{ $summary['received_count'] }} paid</p>
                </article>
                <article class="metric-tile">
                    <p class="text-sm text-slate-400">Pending review</p>
                    <p class="mt-2 text-2xl font-semibold text-white">{{ \App\Support\BillingPlans::formatAmount($summary['pending'], $summary['currency']) }}</p>
                    <p class="mt-1 text-xs text-slate-500">{{ $summary['pending_count'] }} awaiting approval</p>
                </article>
                <article class="metric-tile">
                    <p class="text-sm text-slate-400">Unpaid</p>
                    <p class="mt-2 text-2xl font-semibold text-white">{{ \App\Support\BillingPlans::formatAmount($summary['unpaid'], $summary['currency']) }}</p>
                    <p class="mt-1 text-xs text-slate-500">{{ $summary['unpaid_count'] }} not paid</p>
                </article>
            </section>
        </section>

        <div class="glass-card p-5">
            <h2 class="section-heading mb-4">Residents</h2>
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Resident</th>
                            <th>Plan</th>
                            <th>Period</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Method</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($charges as $charge)
                            <tr>
                                <td>{{ $charge->resident?->name }}</td>
                                <td>{{ $charge->plan?->name }}</td>
                                <td>{{ $charge->periodLabel() }}</td>
                                <td>{{ \App\Support\BillingPlans::formatAmount($charge->amount, $charge->currency) }}</td>
                                <td>{{ str($charge->status)->replace('_', ' ')->headline() }}</td>
                                <td>{{ $charge->paymentMethodLabel() }}</td>
                                <td>
                                    @if ($charge->isDue())
                                        <form method="POST" action="{{ route('app.security-fees.payments.store', $charge) }}" class="flex flex-wrap items-end gap-2">
                                            @csrf
                                            <select name="method" required>
                                                <option value="cash">Cash</option>
                                                <option value="transfer">Transfer</option>
                                                <option value="pos">POS</option>
                                                <option value="other">Other</option>
                                            </select>
                                            <button type="submit" class="btn-secondary">Record payment</button>
                                        </form>
                                    @elseif ($charge->isPendingReview() && $charge->pendingReviewPayment)
                                        <a href="{{ route('app.security-fees.payments.receipt', $charge->pendingReviewPayment) }}" target="_blank" rel="noopener">Receipt</a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7">No charges in this range.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $charges->links() }}</div>
        </div>
    @elseif ($tab === 'pending')
        <section class="glass-card mb-6 p-5">
            <h2 class="section-heading mb-4">Pending payment approval ({{ $pendingPayments->count() }})</h2>
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Resident</th>
                            <th>Period</th>
                            <th>Method</th>
                            <th>Notes</th>
                            <th>Receipt</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($pendingPayments as $payment)
                            <tr>
                                <td>{{ $payment->charge?->resident?->name }}</td>
                                <td>{{ \App\Models\SecurityFeeCharge::formatPeriod($payment->charge?->period) }}</td>
                                <td>{{ str($payment->method)->headline() }}</td>
                                <td>{{ $payment->notes ?: '—' }}</td>
                                <td>
                                    @if ($payment->receipt_path)
                                        <x-action
                                            type="view"
                                            :href="route('app.security-fees.payments.receipt', $payment)"
                                            label="View receipt"
                                            :show-label="true"
                                            target="_blank"
                                            rel="noopener"
                                        />
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="admin-actions">
                                    <form method="POST" action="{{ route('app.security-fees.payments.approve', $payment) }}">
                                        @csrf
                                        <button type="submit" class="btn-primary">Approve</button>
                                    </form>
                                    <form method="POST" action="{{ route('app.security-fees.payments.reject', $payment) }}">
                                        @csrf
                                        <input type="text" name="rejection_reason" placeholder="Reason (optional)">
                                        <button type="submit" class="btn-secondary">Reject</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6">No receipts are waiting for approval.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="glass-card p-5">
            <h2 class="section-heading mb-4">Receipts</h2>
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Resident</th>
                            <th>Period</th>
                            <th>Method</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($receipts as $payment)
                            <tr>
                                <td>{{ $payment->charge?->resident?->name ?? '—' }}</td>
                                <td>{{ \App\Models\SecurityFeeCharge::formatPeriod($payment->charge?->period) }}</td>
                                <td>{{ str($payment->method)->headline() }}</td>
                                <td>{{ \App\Support\BillingPlans::formatAmount($payment->amount, $payment->currency) }}</td>
                                <td>
                                    @if ($payment->isPendingReview())
                                        Awaiting approval
                                    @elseif ($payment->isSuccessful())
                                        Approved
                                    @else
                                        {{ str($payment->status)->headline() }}
                                    @endif
                                </td>
                                <td>
                                    @if ($payment->receipt_path)
                                        <x-action
                                            type="view"
                                            :href="route('app.security-fees.payments.receipt', $payment)"
                                            label="View receipt"
                                            :show-label="true"
                                            target="_blank"
                                            rel="noopener"
                                        />
                                    @else
                                        —
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6">No payment receipts yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    @else
        <div class="admin-grid-2 mb-6">
            <section class="glass-card p-5">
                <h2 class="section-heading mb-4">New levy plan</h2>
                <form method="POST" action="{{ route('app.security-fees.plans.store') }}" class="contact-form">
                    @csrf
                    <label>
                        <span class="field-label--required">Name</span>
                        <input type="text" name="name" value="{{ old('name', 'Monthly security levy') }}" required>
                    </label>
                    <label>
                        <span class="field-label--required">Amount (₦)</span>
                        <input type="number" name="amount_naira" min="1" step="1" value="{{ old('amount_naira') }}" required>
                    </label>
                    <label class="auth-check">
                        <input type="checkbox" name="allow_online_payment" value="1" @checked(old('allow_online_payment', true))>
                        <span>Allow Paystack / online payment</span>
                    </label>
                    <p class="text-xs text-slate-500">
                        @if ($paystackConfigured)
                            This estate’s Paystack account is connected. Residents will see Pay online when this is enabled on the plan.
                        @else
                            Pay online stays hidden until this estate’s Paystack keys are saved on
                            <a href="{{ route('app.estates.edit', $estate) }}" class="underline">estate settings</a>.
                        @endif
                    </p>
                    <button type="submit" class="btn-primary">Save plan</button>
                </form>
            </section>
            <section class="glass-card p-5">
                <h2 class="section-heading mb-4">Generate period charges</h2>
                <form method="POST" action="{{ route('app.security-fees.generate') }}" class="contact-form">
                    @csrf
                    <label>
                        <span class="field-label--required">Plan</span>
                        <select name="security_fee_plan_id" required>
                            @foreach ($plans as $plan)
                                <option value="{{ $plan->id }}">{{ $plan->name }} ({{ \App\Support\BillingPlans::formatAmount($plan->amount, $plan->currency) }})</option>
                            @endforeach
                        </select>
                    </label>
                    <label>
                        <span class="field-label--required">Period</span>
                        <input type="month" name="period" value="{{ old('period', now()->format('Y-m')) }}" required>
                    </label>
                    <button type="submit" class="btn-primary" @disabled($plans->isEmpty())>Generate for residents</button>
                </form>
            </section>
        </div>

        <section class="glass-card p-5">
            <h2 class="section-heading mb-2">Record annual payment</h2>
            <p class="mb-4 text-sm text-slate-400">
                Use this when a resident pays the whole year’s security levy at once (cash, transfer, POS, or other). Missing months are created and marked paid; months already paid are left unchanged.
            </p>
            <form method="POST" action="{{ route('app.security-fees.annual-payments.store') }}" class="contact-form admin-filters">
                @csrf
                <div class="block">
                    <div class="flex">
                        <label class=" mr-4">
                            <span class="field-label--required">Resident</span>
                            <select name="user_id" required>
                                @foreach ($levyPayers as $payer)
                                    <option value="{{ $payer->id }}" @selected((string) old('user_id') === (string) $payer->id)>
                                        {{ $payer->name }}@if ($payer->unit_number) · {{ $payer->unit_number }}@endif
                                    </option>
                                @endforeach
                            </select>
                        </label>
                        <label class=" mr-4">
                            <span class="field-label--required">Plan</span>
                            <select name="security_fee_plan_id" required>
                                @foreach ($plans as $plan)
                                    <option value="{{ $plan->id }}" @selected((string) old('security_fee_plan_id') === (string) $plan->id)>
                                        {{ $plan->name }} ({{ \App\Support\BillingPlans::formatAmount($plan->amount, $plan->currency) }}/month)
                                    </option>
                                @endforeach
                            </select>
                        </label>
                        <label class=" mr-4">
                            <span class="field-label--required">Year</span>
                            <input type="number" name="year" min="2020" max="2100" value="{{ old('year', now()->year) }}" required>
                        </label>
                        <label class=" mr-4">
                            <span class="field-label--required">Method</span>
                            <select name="method" required>
                                <option value="transfer" @selected(old('method') === 'transfer')>Transfer</option>
                                <option value="cash" @selected(old('method') === 'cash')>Cash</option>
                                <option value="pos" @selected(old('method') === 'pos')>POS</option>
                                <option value="other" @selected(old('method') === 'other')>Other</option>
                            </select>
                        </label>                    
                    </div>
                    <div class="flex mt-4">
                        <label  class=" mr-4">
                            <span>Notes</span>
                            <input type="text" name="notes" value="{{ old('notes') }}" placeholder="Teller / reference">
                        </label>
                        <div class="admin-filters__actions pt-6">
                            <button type="submit" class="btn-primary" @disabled($plans->isEmpty() || $levyPayers->isEmpty())>Record annual payment</button>
                        </div>

                    </div>
                </div>
            </form>
        </section>
    @endif
@endsection
