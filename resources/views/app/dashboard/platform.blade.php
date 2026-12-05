@extends('layouts.admin')

@section('title', 'Platform dashboard — Secure Pass')
@section('heading', 'Platform dashboard')

@section('content')
    <section class="admin-stats">
        <article class="metric-tile">
            <p class="text-sm text-slate-400">Estates</p>
            <p class="mt-2 text-2xl font-semibold text-white">{{ $stats['estates'] }}</p>
        </article>
        <article class="metric-tile">
            <p class="text-sm text-slate-400">Users</p>
            <p class="mt-2 text-2xl font-semibold text-white">{{ $stats['users'] }}</p>
        </article>
        <article class="metric-tile">
            <p class="text-sm text-slate-400">Visitor passes</p>
            <p class="mt-2 text-2xl font-semibold text-white">{{ $stats['passes'] }}</p>
        </article>
        <article class="metric-tile">
            <p class="text-sm text-slate-400">Active passes</p>
            <p class="mt-2 text-2xl font-semibold text-white">{{ $stats['active_passes'] }}</p>
        </article>
        <article class="metric-tile">
            <p class="text-sm text-slate-400">Events today</p>
            <p class="mt-2 text-2xl font-semibold text-white">{{ $stats['events_today'] }}</p>
        </article>
    </section>

    <section class="glass-card mt-6 p-5">
        <div class="mb-4 flex items-center justify-between gap-3">
            <h2 class="section-heading">Recent visitor passes</h2>
            <a href="{{ route('app.passes.create') }}" class="btn-primary">New pass</a>
        </div>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Visitor</th>
                        <th>Estate</th>
                        <th>Entry</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($recentPasses as $pass)
                        <tr>
                            <td>{{ $pass->visitor_name }}</td>
                            <td>{{ $pass->estate?->name }}</td>
                            <td>{{ str($pass->entry_method)->headline() }}</td>
                            <td>{{ str($pass->status)->headline() }}</td>
                            <td class="admin-actions">
                                <x-action type="view" :href="route('app.passes.show', $pass)" />
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5">No visitor passes yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
