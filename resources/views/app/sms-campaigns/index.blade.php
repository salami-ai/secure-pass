@extends('layouts.admin')

@section('title', 'Bulk SMS — Secure Pass')
@section('heading', 'Bulk SMS')

@section('content')
    <div class="mb-4 flex justify-end">
        <a href="{{ route('app.sms-campaigns.create') }}" class="btn-primary">New broadcast</a>
    </div>
    <div class="glass-card p-5">
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Title</th>
                        <th>Audience</th>
                        <th>Status</th>
                        <th>Sent</th>
                        <th>Failed</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($campaigns as $campaign)
                        <tr>
                            <td>{{ $campaign->title }}</td>
                            <td>{{ str($campaign->audience)->headline() }}</td>
                            <td>{{ str($campaign->status)->headline() }}</td>
                            <td>{{ $campaign->sent_count }}</td>
                            <td>{{ $campaign->failed_count }}</td>
                            <td class="admin-actions">
                                <x-action type="view" :href="route('app.sms-campaigns.show', $campaign)" />
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6">No broadcasts yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $campaigns->links() }}</div>
    </div>
@endsection
