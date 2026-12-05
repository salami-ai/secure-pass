@extends('layouts.admin')

@section('title', 'EXCO elections — Secure Pass')
@section('heading', 'EXCO elections')

@section('content')
    <div class="mb-4 flex justify-end">
        <a href="{{ route('app.elections.create') }}" class="btn-primary">New election</a>
    </div>

    <div class="glass-card p-5">
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Title</th>
                        <th>Window</th>
                        <th>Status</th>
                        <th>Positions</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($elections as $election)
                        <tr>
                            <td>{{ $election->title }}</td>
                            <td>{{ $election->starts_at->format('M j, Y') }} – {{ $election->ends_at->format('M j, Y') }}</td>
                            <td>{{ str($election->status)->headline() }}</td>
                            <td>{{ $election->positions_count }}</td>
                            <td class="admin-actions">
                                <x-action type="view" :href="route('app.elections.show', $election)" label="View" />
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5">No elections yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $elections->links() }}</div>
    </div>
@endsection
