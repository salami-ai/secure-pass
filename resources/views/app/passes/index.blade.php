@extends('layouts.admin')

@section('title', 'Visitor passes — Secure Pass')
@section('heading', 'Visitor passes')

@section('content')
    @if (auth()->user()->isResident() || auth()->user()->isPlatformAdmin())
        <div class="mb-4 flex justify-end">
            <a href="{{ route('app.passes.create') }}" class="btn-primary">New pass</a>
        </div>
    @endif

    <form method="GET" action="{{ route('app.passes.index') }}" class="glass-card mb-4 p-4 contact-form admin-filters">
        <div class="flex">
            <label class=" mr-4">
                <span>Date</span>
                <input type="date" name="date" value="{{ $filters['date'] }}">
            </label>
            <label class=" mr-4">
                <span>Visitor</span>
                <input type="text" name="visitor" value="{{ $filters['visitor'] }}" placeholder="Name or phone">
            </label>
            @unless (auth()->user()->isResident())
                <label class=" mr-4">
                    <span>Host</span>
                    <select name="host">
                        <option value="">All hosts</option>
                        @foreach ($hosts as $host)
                            <option value="{{ $host->id }}" @selected($filters['host'] == $host->id)>
                                {{ $host->name }}@if ($host->unit_number) ({{ $host->unit_number }}) @endif
                            </option>
                        @endforeach
                    </select>
                </label>
            @endunless
            <label class=" mr-4">
                <span>Gate</span>
                <select name="gate">
                    <option value="">All gates</option>
                    @foreach ($gates as $gate)
                        <option value="{{ $gate }}" @selected($filters['gate'] === $gate)>{{ $gate }}</option>
                    @endforeach
                </select>
            </label>
            <label class=" mr-4">
                <span>Entry</span>
                <select name="entry">
                    <option value="">All entries</option>
                    @foreach (['walk_in', 'vehicle'] as $entry)
                        <option value="{{ $entry }}" @selected($filters['entry'] === $entry)>{{ str($entry)->headline() }}</option>
                    @endforeach
                </select>
            </label>
            <label class=" mr-4">
                <span>Status</span>
                <select name="status">
                    <option value="">All statuses</option>
                    @foreach (['pending', 'approved', 'checked_in', 'checked_out', 'expired', 'denied'] as $status)
                        <option value="{{ $status }}" @selected($filters['status'] === $status)>{{ str($status)->headline() }}</option>
                    @endforeach
                </select>
            </label>
        </div>
        <div class="admin-filters__actions">
            <button type="submit" class="btn-primary">Filter</button>
            <a href="{{ route('app.passes.index') }}" class="btn-secondary">Reset</a>
        </div>
    </form>

    <div class="glass-card p-5">
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Visitor</th>
                        <th>Host</th>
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
                            <td>{{ $pass->host?->name }}</td>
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
                                <a href="{{ route('app.passes.show', $pass) }}">View</a>
                                @if ($pass->canBeEditedBy(auth()->user()))
                                    <a href="{{ route('app.passes.edit', $pass) }}">Edit</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6">No visitor passes found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $passes->links() }}</div>
    </div>
@endsection
