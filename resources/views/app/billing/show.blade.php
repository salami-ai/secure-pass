@extends('layouts.admin')

@section('title', 'Billing — Secure Pass')
@section('heading', 'Billing')

@section('content')
    <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
        <div>
            <p class="text-sm text-slate-400">{{ $estate->name }}</p>
            <p class="mt-1 text-sm text-slate-500">
                Plan: {{ str($estate->subscription_plan)->headline() }}
                • {{ \App\Support\BillingPlans::intervalLabel($estate->billing_interval ?? 'month') }}
                • Status: {{ str($estate->subscription_status)->headline() }}
                @if ($estate->subscriptionPeriodSummary())
                    • {{ $estate->subscriptionPeriodSummary() }}
                @endif
            </p>
        </div>
    </div>

    <section class="glass-card mb-6 p-5">
        @if ($isActive)
            <h2 class="section-heading">Subscription active</h2>
            <p class="mt-2 text-sm text-slate-300">
                {{ str($estate->subscription_plan)->headline() }}
                · {{ \App\Support\BillingPlans::intervalLabel($estate->billing_interval ?? 'month') }}
                @if ($estate->planAmountInKobo())
                    ({{ ($estate->billing_interval ?? 'month') === 'year' ? $annualAmountLabel.'/year' : $monthlyAmountLabel.'/month' }})
                @endif
                .
            </p>
            @if ($expiresAt)
                <p class="mt-3 text-lg font-semibold text-white">
                    Expires {{ $expiresAt->format('M j, Y') }}
                    <span class="text-sm font-normal text-slate-400">({{ $expiresAt->diffForHumans() }})</span>
                </p>
                <p class="mt-1 text-sm text-slate-400">
                    @if ($estate->canSelfServePay())
                        Renew before then to keep gate and visitor access online without interruption.
                    @else
                        Contact Secure Pass before then to renew your enterprise period and keep gate and visitor access online.
                    @endif
                </p>
            @endif
        @elseif ($estate->subscription_status === 'trial')
            <h2 class="section-heading">{{ $trialDays }}-day trial</h2>
            <p class="mt-2 text-sm text-slate-300">
                Your trial
                @if ($expiresAt)
                    expires {{ $expiresAt->format('M j, Y g:i A') }}
                    ({{ $expiresAt->diffForHumans() }})
                @else
                    is active
                @endif
                . Pay before then to keep gate and visitor access online. Annual billing saves {{ $annualDiscountPercent }}%.
            </p>
        @else
            <h2 class="section-heading">Subscription inactive</h2>
            <p class="mt-2 text-sm text-slate-300">
                Access is paused until you renew
                @if ($expiresAt)
                    (last period ended {{ $expiresAt->format('M j, Y') }})
                @endif
                @unless ($estate->canSelfServePay())
                    (Enterprise billing is finalized with Secure Pass)
                @endunless
                .
            </p>
        @endif

        @if ($canPay)
            <div class="mt-5 grid gap-3 sm:grid-cols-2">
                <form method="POST" action="{{ route('app.billing.checkout') }}" class="theme-panel-soft rounded-2xl p-4">
                    @csrf
                    <input type="hidden" name="interval" value="month">
                    <p class="text-sm font-medium text-white">Monthly</p>
                    <p class="mt-1 text-lg font-semibold text-white">{{ $monthlyAmountLabel }}<span class="text-sm font-normal text-slate-400">/month</span></p>
                    <button type="submit" class="btn-secondary mt-3 w-full">
                        {{ $isRenewal ? 'Renew monthly with Paystack' : 'Pay monthly with Paystack' }}
                    </button>
                </form>
                <form method="POST" action="{{ route('app.billing.checkout') }}" class="theme-panel-soft rounded-2xl p-4">
                    @csrf
                    <input type="hidden" name="interval" value="year">
                    <p class="text-sm font-medium text-white">Annual <span class="text-teal-300">Save {{ $annualDiscountPercent }}%</span></p>
                    <p class="mt-1 text-lg font-semibold text-white">{{ $annualAmountLabel }}<span class="text-sm font-normal text-slate-400">/year</span></p>
                    <button type="submit" class="btn-primary mt-3 w-full">
                        {{ $isRenewal ? 'Renew annually with Paystack' : 'Pay annually with Paystack' }}
                    </button>
                </form>
            </div>
        @endif

        @unless ($estate->canSelfServePay())
            <p class="mt-3 text-sm text-slate-400">
                Enterprise plans are billed manually. Email hello@securepass.app or ask your platform contact to activate billing.
            </p>
        @endunless
    </section>

    <section class="glass-card mb-6 p-5">
        <h2 class="section-heading mb-4">Paid add-ons</h2>
        <p class="mb-4 text-sm text-slate-400">
            These modules are billed separately from your gate subscription. Ask Secure Pass to enable or pause them.
        </p>
        <div class="space-y-3">
            @foreach (\App\Support\EstateAddons::all() as $key => $addon)
                <div class="theme-panel-soft rounded-2xl p-4 flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p class="font-medium text-white">{{ $addon['label'] }}</p>
                        <p class="mt-1 text-sm text-slate-400">{{ $addon['detail'] }}</p>
                    </div>
                    <p class="text-sm text-slate-300">
                        {{ $estate->hasAddon($key) ? 'Enabled' : 'Off' }}
                        · {{ $addon['price'] }}
                    </p>
                </div>
            @endforeach
        </div>
    </section>

    <section class="glass-card p-5">
        <h2 class="section-heading mb-4">Payment history</h2>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Reference</th>
                        <th>Plan</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($payments as $payment)
                        <tr>
                            <td>{{ $payment->reference }}</td>
                            <td>
                                {{ str($payment->plan)->headline() }}
                                · {{ \App\Support\BillingPlans::intervalLabel($payment->interval ?? 'month') }}
                            </td>
                            <td>{{ \App\Support\BillingPlans::formatAmount($payment->amount, $payment->currency) }}</td>
                            <td>{{ str($payment->status)->headline() }}</td>
                            <td>{{ ($payment->paid_at ?? $payment->created_at)->format('M j, Y g:i A') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5">No payments yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
