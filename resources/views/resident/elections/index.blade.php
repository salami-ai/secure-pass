@extends('layouts.admin')

@section('title', 'EXCO elections — Secure Pass')
@section('heading', 'EXCO elections')

@section('content')
    <div class="glass-card p-5">
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Title</th>
                        <th>Window</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($elections as $election)
                        <tr>
                            <td>{{ $election->title }}</td>
                            <td>{{ $election->starts_at->format('M j, Y') }} – {{ $election->ends_at->format('M j, Y') }}</td>
                            <td>{{ str($election->status)->headline() }}</td>
                            <td class="admin-actions">
                                @if ($election->status === 'open' && ! $election->usesEmailVoting())
                                    <a href="{{ route('resident.elections.show', $election) }}">Vote</a>
                                @else
                                    <x-action type="view" :href="route('resident.elections.show', $election)" />
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4">No elections are available yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $elections->links() }}</div>
    </div>
@endsection
