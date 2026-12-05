@extends('layouts.admin')

@section('title', $campaign->title.' — Secure Pass')
@section('heading', $campaign->title)

@section('content')
    <p class="mb-4 text-sm text-slate-400">
        {{ str($campaign->audience)->headline() }}
        • {{ $campaign->sent_count }} sent
        • {{ $campaign->failed_count }} failed
        @if ($campaign->sent_at)
            • {{ $campaign->sent_at->format('M j, Y g:i A') }}
        @endif
    </p>
    <section class="glass-card mb-4 p-5">
        <p class="text-sm text-slate-300 whitespace-pre-wrap">{{ $campaign->body }}</p>
    </section>
    <section class="glass-card p-5">
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Recipient</th>
                        <th>Phone</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($campaign->messages as $message)
                        <tr>
                            <td>{{ $message->user?->name ?? '—' }}</td>
                            <td>{{ $message->phone }}</td>
                            <td>{{ str($message->status)->headline() }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3">No recipients.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
