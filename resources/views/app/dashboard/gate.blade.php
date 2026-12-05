@extends('layouts.admin')

@section('title', 'Gate dashboard — Secure Pass')
@section('heading', 'Gate desk')

@section('content')
    <div class="mb-4">
        <p class="text-sm text-slate-400">{{ $estate->name }} • {{ auth()->user()->unit_number ?: 'Main Gate' }}</p>
        <p class="mt-1 text-sm text-slate-500">Check visitors in and out as they arrive or leave.</p>
    </div>

    <section class="admin-stats">
        <article class="metric-tile">
            <p class="text-sm text-slate-400">Expected today</p>
            <p class="mt-2 text-2xl font-semibold text-white">{{ $stats['expected_today'] }}</p>
        </article>
        <article class="metric-tile">
            <p class="text-sm text-slate-400">Ready for gate</p>
            <p class="mt-2 text-2xl font-semibold text-white">{{ $stats['awaiting_arrival'] }}</p>
            <p class="mt-1 text-xs text-slate-500">Approved arrivals</p>
        </article>
        <article class="metric-tile">
            <p class="text-sm text-slate-400">Awaiting approval</p>
            <p class="mt-2 text-2xl font-semibold text-white">{{ $stats['awaiting_approval'] }}</p>
            <p class="mt-1 text-xs text-slate-500">Pending host</p>
        </article>
        <article class="metric-tile">
            <p class="text-sm text-slate-400">On site now</p>
            <p class="mt-2 text-2xl font-semibold text-white">{{ $stats['on_site'] }}</p>
        </article>
        <article class="metric-tile">
            <p class="text-sm text-slate-400">Checked out today</p>
            <p class="mt-2 text-2xl font-semibold text-white">{{ $stats['checked_out_today'] }}</p>
        </article>
    </section>

    <section class="glass-card mt-6 p-5">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="section-heading">Quick pass lookup</h2>
                <p class="mt-1 text-sm text-slate-400">Enter a pass code to find a visitor instantly.</p>
            </div>
            <a href="{{ route('app.gate.lookup') }}" class="btn-primary">Open lookup</a>
        </div>
        <form method="POST" action="{{ route('app.gate.lookup') }}" class="contact-form">
            @csrf
            <label>
                <span class="field-label--required">Pass code</span>
                <input type="text" name="otp_code" inputmode="numeric" pattern="[0-9]*" maxlength="10" placeholder="e.g. 483921" class="font-mono tracking-widest" required>
            </label>
            <button type="submit" class="btn-secondary">Look up</button>
        </form>
    </section>

    <section class="glass-card mt-6 p-5">
        <div class="mb-4 flex items-center justify-between gap-3">
            <h2 class="section-heading">Live gate queue</h2>
            <a href="{{ route('app.passes.index') }}" class="btn-secondary">All passes</a>
        </div>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Visitor</th>
                        <th>Host</th>
                        <th>Entry</th>
                        <th>Arrival</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($queue as $pass)
                        <tr>
                            <td>
                                <a href="{{ route('app.passes.show', $pass) }}">{{ $pass->visitor_name }}</a>
                                @if ($pass->plate_number)
                                    <div class="text-xs text-slate-500">{{ $pass->plate_number }}</div>
                                @endif
                            </td>
                            <td>{{ $pass->host?->name }}</td>
                            <td>{{ str($pass->entry_method)->headline() }}</td>
                            <td>{{ $pass->scheduled_for?->format('g:i A') }}</td>
                            <td>{{ str($pass->status)->headline() }}</td>
                            <td>
                                <div class="admin-actions">
                                    @include('app.passes._gate-actions', ['pass' => $pass])
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6">No visitors in the gate queue right now.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="glass-card mt-6 p-5">
        <h2 class="section-heading mb-4">Recent gate activity</h2>
        <div class="space-y-3">
            @forelse ($recentEvents as $event)
                <div class="theme-panel-soft p-3 text-sm text-slate-300">
                    <p class="font-medium text-white">{{ str($event->event_type)->headline() }} • {{ $event->visitorPass?->visitor_name ?? 'Visitor' }}</p>
                    <p class="mt-1 text-slate-400">{{ $event->verified_by }} • {{ $event->event_time->format('g:i A') }}</p>
                </div>
            @empty
                <p class="text-sm text-slate-400">No recent gate events.</p>
            @endforelse
        </div>
    </section>
@endsection
