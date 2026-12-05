@extends('layouts.admin')

@section('title', 'Access requests — Secure Pass')
@section('heading', 'Estate access requests')

@section('content')
    <section class="admin-stats mb-6">
        <article class="metric-tile">
            <p class="text-sm text-slate-400">Pending</p>
            <p class="mt-2 text-2xl font-semibold text-white">{{ $counts['pending'] }}</p>
        </article>
        <article class="metric-tile">
            <p class="text-sm text-slate-400">Approved</p>
            <p class="mt-2 text-2xl font-semibold text-white">{{ $counts['approved'] }}</p>
        </article>
        <article class="metric-tile">
            <p class="text-sm text-slate-400">Rejected</p>
            <p class="mt-2 text-2xl font-semibold text-white">{{ $counts['rejected'] }}</p>
        </article>
    </section>

    <form method="GET" class="glass-card mb-4 flex flex-wrap items-end gap-3 p-4">
        <label class="min-w-40">
            <span class="mb-1 block text-xs text-slate-500">Status</span>
            <select name="status">
                @foreach (['pending', 'approved', 'rejected', 'all'] as $option)
                    <option value="{{ $option }}" @selected($status === $option)>{{ str($option)->headline() }}</option>
                @endforeach
            </select>
        </label>
        <button type="submit" class="btn-secondary">Filter</button>
    </form>

    <div class="glass-card p-5">
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Submitted</th>
                        <th>Estate</th>
                        <th>Contact</th>
                        <th>Plan</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($requests as $item)
                        <tr>
                            <td>{{ $item->created_at->format('M j, g:i A') }}</td>
                            <td>
                                <div>{{ $item->estate_name }}</div>
                                <div class="text-xs text-slate-500">{{ $item->city }}, {{ $item->state }}</div>
                            </td>
                            <td>
                                <div>{{ $item->contact_name }}</div>
                                <div class="text-xs text-slate-500">{{ $item->contact_email }}</div>
                            </td>
                            <td>{{ str($item->requested_plan)->headline() }}</td>
                            <td>
                                <span @class([
                                    'pass-status-pill',
                                    'pass-status-pill--pending' => $item->status === 'pending',
                                    'pass-status-pill--approved' => $item->status === 'approved',
                                    'pass-status-pill--expired' => $item->status === 'rejected',
                                ])>
                                    {{ str($item->status)->headline() }}
                                </span>
                            </td>
                            <td class="admin-actions">
                                <a href="{{ route('app.platform.access-requests.show', $item) }}">Review</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6">No access requests found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $requests->links() }}</div>
    </div>
@endsection
