@extends('layouts.admin')

@section('title', 'WhatsApp share — Secure Pass')
@section('heading', 'WhatsApp share')

@section('content')
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-slate-400">
            Share visitor passes on WhatsApp without SMS cost
            @if ($resident->unit_number)
                • Unit {{ $resident->unit_number }}
            @endif
            .
        </p>
        <div class="admin-actions">
            <a href="{{ route('app.passes.create') }}" class="btn-primary">New pass</a>
            <a href="{{ route('app.passes.index') }}" class="btn-secondary">Visitor passes</a>
        </div>
    </div>

    <div class="glass-card p-5">
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Visitor</th>
                        <th>Purpose</th>
                        <th>Entry</th>
                        <th>Arrival</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($passes as $pass)
                        <tr>
                            <td>{{ $pass->visitor_name }}</td>
                            <td>{{ $pass->visit_purpose }}</td>
                            <td>{{ str($pass->entry_method)->headline() }}</td>
                            <td>{{ $pass->scheduled_for?->format('M j, g:i A') }}</td>
                            <td>
                                <span @class([
                                    'pass-status-pill',
                                    'pass-status-pill--pending' => $pass->status === 'pending',
                                    'pass-status-pill--approved' => $pass->status === 'approved',
                                    'pass-status-pill--checked-in' => $pass->status === 'checked_in',
                                    'pass-status-pill--checked-out' => $pass->status === 'checked_out',
                                    'pass-status-pill--expired' => $pass->status === 'expired',
                                    'pass-status-pill--denied' => $pass->status === 'denied',
                                ])>
                                    {{ str($pass->status)->headline() }}
                                </span>
                            </td>
                            <td class="admin-actions">
                                <x-action type="share" :href="route('resident.passes.show', $pass)" />
                                <x-action type="view" :href="route('app.passes.show', $pass)" />
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6">No visitor passes yet. Create a pass for a guest to share it on WhatsApp.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $passes->links() }}</div>
    </div>
@endsection
