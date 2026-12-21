@extends('layouts.admin')

@section('title', 'Election Nominations')
@section('heading', 'Election Nominations')

@section('content')
<div class="admin-stats-grid mb-6">
    <div class="metric-tile">
        <div class="metric-tile__value">{{ $stats['total'] }}</div>
        <div class="metric-tile__label">Total</div>
    </div>
    <div class="metric-tile">
        <div class="metric-tile__value text-amber-400">{{ $stats['pending'] }}</div>
        <div class="metric-tile__label">Pending</div>
    </div>
    <div class="metric-tile">
        <div class="metric-tile__value text-emerald-400">{{ $stats['accepted'] }}</div>
        <div class="metric-tile__label">Accepted</div>
    </div>
    <div class="metric-tile">
        <div class="metric-tile__value text-rose-400">{{ $stats['rejected'] }}</div>
        <div class="metric-tile__label">Rejected</div>
    </div>
</div>

<div class="admin-card">
    <div class="admin-card__header">
        <h2>All Nominations</h2>
        <a href="{{ route('nominations.create', ['estate' => $estate->slug]) }}" target="_blank" class="btn-secondary text-sm">
            Share Nomination Form
        </a>
    </div>

    @if ($nominations->isEmpty())
        <div class="admin-empty">
            <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
                <circle cx="9" cy="7" r="4"/>
                <path d="M23 21v-2a4 4 0 0 0-3-3.87"/>
                <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
            </svg>
            <p>No nominations yet.</p>
            <p class="text-slate-400 text-sm">Share the nomination form link with residents.</p>
        </div>
    @else
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Nominee</th>
                        <th>Position</th>
                        <th>Proposer</th>
                        <th>Status</th>
                        <th>Submitted</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($nominations as $nomination)
                        <tr>
                            <td>
                                <div class="admin-table__primary">{{ $nomination->nominee_name }}</div>
                                <div class="admin-table__secondary">{{ $nomination->nominee_unit }}</div>
                            </td>
                            <td>{{ $nomination->positionLabel() }}</td>
                            <td>
                                <div class="admin-table__secondary">{{ $nomination->proposer_name }}</div>
                            </td>
                            <td>
                                <span @class([
                                    'pass-status-pill',
                                    'pass-status-pill--pending' => $nomination->isPending(),
                                    'pass-status-pill--checked-in' => $nomination->isAccepted(),
                                    'pass-status-pill--denied' => $nomination->isRejected() || $nomination->isDeclined(),
                                ])>
                                    {{ $nomination->statusLabel() }}
                                </span>
                            </td>
                            <td>{{ $nomination->created_at->format('M j, g:i A') }}</td>
                            <td>
                                <a href="{{ route('app.nominations.show', $nomination) }}" class="btn-secondary text-xs">
                                    View
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="admin-pagination">
            {{ $nominations->links() }}
        </div>
    @endif
</div>
@endsection
