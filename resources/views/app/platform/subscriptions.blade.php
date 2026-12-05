@extends('layouts.admin')

@section('title', 'Subscriptions — Secure Pass')
@section('heading', 'Subscriptions & SMS')

@section('content')
    <section class="admin-stats mb-6">
        <article class="metric-tile">
            <p class="text-sm text-slate-400">Active</p>
            <p class="mt-2 text-2xl font-semibold text-white">{{ $summary['active'] }}</p>
        </article>
        <article class="metric-tile">
            <p class="text-sm text-slate-400">Trial</p>
            <p class="mt-2 text-2xl font-semibold text-white">{{ $summary['trial'] }}</p>
        </article>
        <article class="metric-tile">
            <p class="text-sm text-slate-400">Suspended</p>
            <p class="mt-2 text-2xl font-semibold text-white">{{ $summary['suspended'] }}</p>
        </article>
        <article class="metric-tile">
            <p class="text-sm text-slate-400">SMS active</p>
            <p class="mt-2 text-2xl font-semibold text-white">{{ $summary['sms_active'] }}</p>
        </article>
        <article class="metric-tile">
            <p class="text-sm text-slate-400">SMS past due</p>
            <p class="mt-2 text-2xl font-semibold text-white">{{ $summary['sms_past_due'] }}</p>
        </article>
    </section>

    <form method="GET" class="glass-card mb-4 flex flex-wrap items-end gap-3 p-4">
        <label class="min-w-40 flex-1">
            <span class="mb-1 block text-xs text-slate-500">Status</span>
            <select name="status">
                <option value="">All statuses</option>
                @foreach (['trial', 'active', 'suspended', 'cancelled'] as $status)
                    <option value="{{ $status }}" @selected(request('status') === $status)>{{ str($status)->headline() }}</option>
                @endforeach
            </select>
        </label>
        <label class="min-w-40 flex-1">
            <span class="mb-1 block text-xs text-slate-500">Plan</span>
            <select name="plan">
                <option value="">All plans</option>
                @foreach (['starter', 'growth', 'enterprise'] as $plan)
                    <option value="{{ $plan }}" @selected(request('plan') === $plan)>{{ str($plan)->headline() }}</option>
                @endforeach
            </select>
        </label>
        <label class="auth-check mb-2">
            <input type="checkbox" name="sms_only" value="1" @checked(request()->boolean('sms_only'))>
            <span>SMS enabled only</span>
        </label>
        <button type="submit" class="btn-secondary">Filter</button>
    </form>

    <div class="space-y-4">
        @foreach ($estates as $estate)
            <form method="POST" action="{{ route('app.platform.subscriptions.update', $estate) }}" class="glass-card p-4">
                @csrf
                @method('PUT')
                <div class="mb-3 flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 class="section-heading">{{ $estate->name }}</h2>
                        <p class="mt-1 text-sm text-slate-400">
                            {{ $estate->city }}, {{ $estate->state }} • {{ $estate->users_count }} users • {{ $estate->visitor_passes_count }} passes
                            @if ($estate->subscriptionPeriodSummary())
                                • {{ $estate->subscriptionPeriodSummary() }}
                            @endif
                        </p>
                    </div>
                    <x-action type="view" :href="route('app.estates.show', $estate)" class="btn-secondary" label="View estate" />
                </div>
                <div class="contact-form" style="grid-template-columns: repeat(auto-fit, minmax(10rem, 1fr)); display: grid; gap: 0.75rem;">
                    <p class="form-required-note" style="grid-column: 1 / -1;">Required fields are marked with <span class="field-label--required"></span></p>
                    <label>
                        <span class="field-label--required">Plan</span>
                        <select name="subscription_plan" required>
                            @foreach (['starter', 'growth', 'enterprise'] as $plan)
                                <option value="{{ $plan }}" @selected($estate->subscription_plan === $plan)>{{ str($plan)->headline() }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label>
                        <span class="field-label--required">Billing</span>
                        <select name="billing_interval" required>
                            <option value="month" @selected(($estate->billing_interval ?? 'month') === 'month')>Monthly</option>
                            <option value="year" @selected(($estate->billing_interval ?? 'month') === 'year')>Annual (10% off)</option>
                        </select>
                    </label>
                    <label>
                        <span class="field-label--required">Status</span>
                        <select name="subscription_status" required>
                            @foreach (['trial', 'active', 'suspended', 'cancelled'] as $status)
                                <option value="{{ $status }}" @selected($estate->subscription_status === $status)>{{ str($status)->headline() }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label>
                        <span class="field-label--required">Max units</span>
                        <input type="number" name="max_units" min="1" value="{{ $estate->max_units }}" required>
                    </label>
                    <label>
                        <span>Period ends</span>
                        <input type="date" name="subscription_renews_at" value="{{ optional($estate->subscription_renews_at)->format('Y-m-d') }}">
                    </label>
                    <label>
                        <span class="field-label--required">SMS billing</span>
                        <select name="sms_billing_status" required>
                            @foreach (['disabled', 'active', 'past_due'] as $status)
                                <option value="{{ $status }}" @selected($estate->sms_billing_status === $status)>{{ str($status)->headline() }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="auth-check" style="align-self: end; margin-bottom: 0.55rem;">
                        <input type="checkbox" name="sms_enabled" value="1" @checked($estate->sms_enabled)>
                        <span>SMS OTP add-on</span>
                    </label>
                    <label class="auth-check" style="align-self: end; margin-bottom: 0.55rem;">
                        <input type="checkbox" name="bulk_sms_enabled" value="1" @checked($estate->bulk_sms_enabled)>
                        <span>Bulk SMS add-on</span>
                    </label>
                    <label class="auth-check" style="align-self: end; margin-bottom: 0.55rem;">
                        <input type="checkbox" name="elections_enabled" value="1" @checked($estate->elections_enabled)>
                        <span>EXCO elections add-on</span>
                    </label>
                    <label class="auth-check" style="align-self: end; margin-bottom: 0.55rem;">
                        <input type="checkbox" name="security_fees_enabled" value="1" @checked($estate->security_fees_enabled)>
                        <span>Security fees add-on</span>
                    </label>
                    <div style="align-self: end;">
                        <button type="submit" class="btn-primary">Save</button>
                    </div>
                </div>
            </form>
        @endforeach
    </div>

    <div class="mt-4">{{ $estates->links() }}</div>
@endsection
