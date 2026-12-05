@extends('layouts.admin')

@section('title', 'Estate admin — Secure Pass')
@section('heading', 'Estate admin')

@section('content')
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <div>
            <p class="text-sm text-slate-400">{{ $estate->name }} • {{ $estate->city }}</p>
            <p class="mt-1 text-sm text-slate-500">
                Plan: {{ str($estate->subscription_plan)->headline() }}
                • Status: {{ str($estate->subscription_status)->headline() }}
                @if ($estate->subscriptionPeriodSummary())
                    • {{ $estate->subscriptionPeriodSummary() }}
                @endif
                • OTP: {{ str($stats['otp_channel'])->replace('_', ' ')->headline() }}
                • SMS: {{ $stats['sms_enabled'] ? 'Enabled' : 'Off' }}
            </p>
        </div>
        <div class="admin-actions">
            <a href="{{ route('app.passes.index') }}" class="btn-primary">View passes</a>
            <a href="{{ route('app.users.create') }}" class="btn-secondary">Invite user</a>
            <a href="{{ route('app.billing.show') }}" class="btn-secondary">Billing</a>
            <a href="{{ route('app.estates.edit', $estate) }}" class="btn-secondary">Estate settings</a>
        </div>
    </div>

    <section class="admin-stats admin-stats--6">
        <article class="metric-tile">
            <p class="text-sm text-slate-400">Residents</p>
            <p class="mt-2 text-2xl font-semibold text-white">{{ $stats['residents'] }}</p>
        </article>
        <article class="metric-tile">
            <p class="text-sm text-slate-400">Guards</p>
            <p class="mt-2 text-2xl font-semibold text-white">{{ $stats['guards'] }}</p>
        </article>
        <article class="metric-tile">
            <p class="text-sm text-slate-400">Pending arrivals</p>
            <p class="mt-2 text-2xl font-semibold text-white">{{ $stats['pending_arrivals'] }}</p>
        </article>
        <article class="metric-tile">
            <p class="text-sm text-slate-400">Visitors on site</p>
            <p class="mt-2 text-2xl font-semibold text-white">{{ $stats['on_site'] }}</p>
        </article>
        <article class="metric-tile">
            <p class="text-sm text-slate-400">Walk-ins today</p>
            <p class="mt-2 text-2xl font-semibold text-white">{{ $stats['walk_ins_today'] }}</p>
        </article>
        <article class="metric-tile">
            <p class="text-sm text-slate-400">Vehicles today</p>
            <p class="mt-2 text-2xl font-semibold text-white">{{ $stats['vehicles_today'] }}</p>
        </article>
    </section>

    <div class="admin-grid-2 mt-6">
        <section class="glass-card p-5">
            <div class="mb-4 flex items-center justify-between gap-3">
                <h2 class="section-heading">Upcoming arrivals</h2>
                <a href="{{ route('app.passes.index') }}" class="btn-secondary">All passes</a>
            </div>
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Visitor</th>
                            <th>Host</th>
                            <th>When</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($upcomingPasses as $pass)
                            <tr>
                                <td><a href="{{ route('app.passes.show', $pass) }}">{{ $pass->visitor_name }}</a></td>
                                <td>{{ $pass->host?->name }}</td>
                                <td>{{ $pass->scheduled_for?->format('D, g:i A') }}</td>
                                <td>{{ str($pass->status)->headline() }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4">No upcoming arrivals.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="glass-card p-5">
            <div class="mb-4 flex items-center justify-between gap-3">
                <h2 class="section-heading">Recent gate activity</h2>
                <a href="{{ route('app.audit.index') }}" class="btn-secondary">Audit trail</a>
            </div>
            <div class="space-y-3">
                @forelse ($recentEvents as $event)
                    <div class="theme-panel-soft p-3 text-sm text-slate-300">
                        <p class="font-medium text-white">{{ str($event->event_type)->headline() }} • {{ $event->visitorPass?->visitor_name ?? 'Visitor' }}</p>
                        <p class="mt-1 text-slate-400">{{ $event->gate_name }} • {{ $event->event_time->format('M j, g:i A') }}</p>
                    </div>
                @empty
                    <p class="text-sm text-slate-400">No gate events yet.</p>
                @endforelse
            </div>
        </section>
    </div>
@endsection
