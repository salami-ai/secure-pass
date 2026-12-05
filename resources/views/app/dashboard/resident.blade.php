@extends('layouts.admin')

@section('title', 'My dashboard — Secure Pass')
@section('heading', 'My visitors')

@section('content')
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-slate-400">Create and share visitor passes for your unit.</p>
        <div class="admin-actions">
            <a href="{{ route('app.passes.create') }}" class="btn-primary">New pass</a>
            <a href="{{ route('resident.passes.index') }}" class="btn-secondary">WhatsApp share</a>
        </div>
    </div>

    <section class="admin-stats">
        <article class="metric-tile">
            <p class="text-sm text-slate-400">My passes</p>
            <p class="mt-2 text-2xl font-semibold text-white">{{ $stats['my_passes'] }}</p>
        </article>
        <article class="metric-tile">
            <p class="text-sm text-slate-400">Upcoming</p>
            <p class="mt-2 text-2xl font-semibold text-white">{{ $stats['upcoming'] }}</p>
        </article>
        <article class="metric-tile">
            <p class="text-sm text-slate-400">On site</p>
            <p class="mt-2 text-2xl font-semibold text-white">{{ $stats['on_site'] }}</p>
        </article>
    </section>

    <section class="glass-card mt-6 p-5">
        <h2 class="section-heading mb-4">Recent passes</h2>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Visitor</th>
                        <th>Entry</th>
                        <th>Arrival</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($recentPasses as $pass)
                        <tr>
                            <td>{{ $pass->visitor_name }}</td>
                            <td>{{ str($pass->entry_method)->headline() }}</td>
                            <td>{{ $pass->scheduled_for?->format('M j, g:i A') }}</td>
                            <td>{{ str($pass->status)->headline() }}</td>
                            <td class="admin-actions">
                                <x-action type="view" :href="route('app.passes.show', $pass)" />
                                <x-action type="share" :href="route('resident.passes.show', $pass)" />
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5">No passes yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
