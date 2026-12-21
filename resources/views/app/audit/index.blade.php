@extends('layouts.admin')

@section('title', 'Audit trail — Secure Pass')
@section('heading', 'Audit trail')

@section('content')
    <p class="mb-4 text-sm text-slate-400">
        Gate check-ins, check-outs, approvals, and account changes
        @if (auth()->user()->isEstateAdmin() && auth()->user()->estate)
            for {{ auth()->user()->estate->name }}
        @endif
        .
    </p>

    <form method="GET" action="{{ route('app.audit.index') }}" class="glass-card mb-4 p-4 contact-form admin-filters">
        <label>
            <span>Date</span>
            <input type="date" name="date" value="{{ $filters['date'] }}">
        </label>
        @if (auth()->user()->isPlatformAdmin())
            <label>
                <span>Estate</span>
                <select name="estate_id">
                    <option value="">All estates</option>
                    @foreach ($estates as $estate)
                        <option value="{{ $estate->id }}" @selected($filters['estate_id'] == $estate->id)>{{ $estate->name }}</option>
                    @endforeach
                </select>
            </label>
        @endif
        <label>
            <span>Visitor</span>
            <input type="text" name="visitor" value="{{ $filters['visitor'] }}" placeholder="Visitor name">
        </label>
        <label>
            <span>Event</span>
            <select name="event_type">
                <option value="">All events</option>
                @foreach ($eventTypes as $type)
                    <option value="{{ $type }}" @selected($filters['event_type'] === $type)>{{ str($type)->headline() }}</option>
                @endforeach
            </select>
        </label>
        <label>
            <span>Gate</span>
            <select name="gate">
                <option value="">All gates</option>
                @foreach ($gates as $gate)
                    <option value="{{ $gate }}" @selected($filters['gate'] === $gate)>{{ $gate }}</option>
                @endforeach
            </select>
        </label>
        <label>
            <span>Recorded by</span>
            <input type="text" name="actor" value="{{ $filters['actor'] }}" placeholder="Guard or host">
        </label>
        <div class="admin-filters__actions">
            <button type="submit" class="btn-primary">Filter</button>
            <a href="{{ route('app.audit.index') }}" class="btn-secondary">Reset</a>
        </div>
    </form>

    <div class="glass-card p-5">
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>When</th>
                        @if (auth()->user()->isPlatformAdmin())
                            <th>Estate</th>
                        @endif
                        <th>Event</th>
                        <th>Visitor</th>
                        <th>Host</th>
                        <th>Gate</th>
                        <th>Entry</th>
                        <th>Recorded by</th>
                        <th>Notes</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($events as $event)
                        <tr>
                            <td>{{ $event->event_time->format('M j, g:i A') }}</td>
                            @if (auth()->user()->isPlatformAdmin())
                                <td>{{ $event->estate?->name }}</td>
                            @endif
                            <td>{{ str($event->event_type)->headline() }}</td>
                            <td>
                                @if ($event->visitorPass)
                                    <a href="{{ route('app.passes.show', $event->visitorPass) }}">{{ $event->visitorPass->visitor_name }}</a>
                                @else
                                    —
                                @endif
                            </td>
                            <td>{{ $event->visitorPass?->host?->name ?? '—' }}</td>
                            <td>{{ $event->gate_name }}</td>
                            <td>{{ str($event->entry_method)->headline() }}</td>
                            <td>{{ $event->verified_by }}</td>
                            <td>{{ $event->notes ?: '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ auth()->user()->isPlatformAdmin() ? 9 : 8 }}">No audit events found for this date.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $events->links() }}</div>
    </div>

    <h2 class="mb-3 mt-8 text-lg font-semibold text-white">Account changes</h2>
    <div class="glass-card p-5">
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>When</th>
                        @if (auth()->user()->isPlatformAdmin())
                            <th>Estate</th>
                        @endif
                        <th>Who</th>
                        <th>What</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($accountLogs as $log)
                        <tr>
                            <td>{{ $log->created_at->format('M j, g:i A') }}</td>
                            @if (auth()->user()->isPlatformAdmin())
                                <td>{{ $log->estateLabel() }}</td>
                            @endif
                            <td>{{ $log->actorLabel() }}</td>
                            <td>
                                {{ $log->summary }}
                                @if ($log->changeSummary() !== '')
                                    <span class="mt-1 block text-sm text-slate-400">{{ $log->changeSummary() }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ auth()->user()->isPlatformAdmin() ? 4 : 3 }}">No account changes for this date.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $accountLogs->links() }}</div>
    </div>
@endsection
