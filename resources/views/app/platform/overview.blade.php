@extends('layouts.admin')

@section('title', 'Platform overview — Secure Pass')
@section('heading', 'Platform overview')

@section('content')
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-slate-400">Cross-estate control plane for subscriptions, SMS add-ons, and operational health.</p>
        <div class="admin-actions">
            <a href="{{ route('app.platform.access-requests.index') }}" class="btn-primary">Access requests</a>
            <a href="{{ route('app.estates.create') }}" class="btn-secondary">Add estate</a>
            <a href="{{ route('app.platform.subscriptions') }}" class="btn-secondary">Subscriptions</a>
            <a href="{{ route('app.platform.support') }}" class="btn-secondary">Support lookup</a>
        </div>
    </div>

    <section class="admin-stats admin-stats--6">
        <article class="metric-tile">
            <p class="text-sm text-slate-400">Estates</p>
            <p class="mt-2 text-2xl font-semibold text-white">{{ $stats['estates_total'] }}</p>
            <p class="mt-1 text-xs text-slate-500">{{ $stats['estates_active'] }} active • {{ $stats['estates_trial'] }} trial</p>
        </article>
        <article class="metric-tile">
            <p class="text-sm text-slate-400">SMS add-ons</p>
            <p class="mt-2 text-2xl font-semibold text-white">{{ $stats['sms_enabled'] }}</p>
            <p class="mt-1 text-xs text-slate-500">Estates with SMS enabled</p>
        </article>
        <article class="metric-tile">
            <p class="text-sm text-slate-400">Tenant users</p>
            <p class="mt-2 text-2xl font-semibold text-white">{{ $stats['users_total'] }}</p>
        </article>
        <article class="metric-tile">
            <p class="text-sm text-slate-400">Active passes</p>
            <p class="mt-2 text-2xl font-semibold text-white">{{ $stats['passes_active'] }}</p>
        </article>
        <article class="metric-tile">
            <p class="text-sm text-slate-400">Events today</p>
            <p class="mt-2 text-2xl font-semibold text-white">{{ $stats['events_today'] }}</p>
        </article>
        <article class="metric-tile">
            <p class="text-sm text-slate-400">Pending requests</p>
            <p class="mt-2 text-2xl font-semibold text-white">{{ $stats['access_requests_pending'] }}</p>
            <p class="mt-1 text-xs text-slate-500">Estates waiting for approval</p>
        </article>
        <article class="metric-tile">
            <p class="text-sm text-slate-400">OTP health</p>
            <p class="mt-2 text-2xl font-semibold text-white">{{ $stats['otp_verified'] }}</p>
            <p class="mt-1 text-xs text-slate-500">{{ $stats['otp_pending_share'] }} pending share</p>
        </article>
    </section>

    <div class="admin-grid-2 mt-6">
        <section class="glass-card p-5">
            <div class="mb-4 flex items-center justify-between gap-3">
                <h2 class="section-heading">Estates</h2>
                <a href="{{ route('app.estates.index') }}" class="btn-secondary">Manage all</a>
            </div>
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Estate</th>
                            <th>Plan</th>
                            <th>Status</th>
                            <th>Users</th>
                            <th>Active</th>
                            <th>Today</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($estates as $estate)
                            <tr>
                                <td>
                                    <a href="{{ route('app.estates.show', $estate) }}">{{ $estate->name }}</a>
                                    <div class="text-xs text-slate-500">{{ $estate->city }}</div>
                                </td>
                                <td>{{ str($estate->subscription_plan)->headline() }}</td>
                                <td>
                                    {{ str($estate->subscription_status)->headline() }}
                                    @if ($estate->subscriptionPeriodSummary())
                                        <div class="text-xs text-slate-500">{{ $estate->subscriptionPeriodSummary() }}</div>
                                    @endif
                                </td>
                                <td>{{ $estate->users_count }}</td>
                                <td>{{ $estate->active_passes_count }}</td>
                                <td>{{ $estate->events_today_count }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-4 flex flex-wrap gap-2 text-xs text-slate-400">
                @foreach (['starter', 'growth', 'enterprise'] as $plan)
                    <span class="status-pill border-white/10 bg-white/5">
                        {{ str($plan)->headline() }}: {{ $planBreakdown[$plan] ?? 0 }}
                    </span>
                @endforeach
            </div>
        </section>

        <section class="glass-card p-5">
            <div class="mb-4 flex items-center justify-between gap-3">
                <h2 class="section-heading">Live platform activity</h2>
                <a href="{{ route('app.platform.activity') }}" class="btn-secondary">View all</a>
            </div>
            <div class="space-y-3">
                @forelse ($recentEvents as $event)
                    <div class="theme-panel-soft p-3 text-sm text-slate-300">
                        <p class="font-medium text-white">
                            {{ str($event->event_type)->headline() }}
                            • {{ $event->visitorPass?->visitor_name ?? 'System' }}
                        </p>
                        <p class="mt-1 text-slate-400">
                            {{ $event->estate?->name }} • {{ $event->gate_name }} • {{ $event->event_time->format('M j, g:i A') }}
                        </p>
                    </div>
                @empty
                    <p class="text-sm text-slate-400">No recent events.</p>
                @endforelse
            </div>
        </section>
    </div>
@endsection
