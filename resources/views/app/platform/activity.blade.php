@extends('layouts.admin')

@section('title', 'Platform activity — Secure Pass')
@section('heading', 'Cross-estate activity')

@section('content')
    <form method="GET" class="glass-card mb-4 flex flex-wrap items-end gap-3 p-4">
        <label class="min-w-48 flex-1">
            <span class="mb-1 block text-xs text-slate-500">Estate</span>
            <select name="estate_id">
                <option value="">All estates</option>
                @foreach ($estates as $estate)
                    <option value="{{ $estate->id }}" @selected((string) request('estate_id') === (string) $estate->id)>{{ $estate->name }}</option>
                @endforeach
            </select>
        </label>
        <label class="min-w-40 flex-1">
            <span class="mb-1 block text-xs text-slate-500">Event type</span>
            <select name="event_type">
                <option value="">All types</option>
                @foreach (['check_in', 'check_out', 'pre_cleared', 'otp_sent', 'whatsapp_share_prepared'] as $type)
                    <option value="{{ $type }}" @selected(request('event_type') === $type)>{{ str($type)->headline() }}</option>
                @endforeach
            </select>
        </label>
        <button type="submit" class="btn-secondary">Filter</button>
    </form>

    <div class="admin-grid-2">
        <section class="glass-card p-5">
            <h2 class="section-heading mb-4">Gate & access events</h2>
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>When</th>
                            <th>Estate</th>
                            <th>Event</th>
                            <th>Visitor</th>
                            <th>By</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($events as $event)
                            <tr>
                                <td>{{ $event->event_time->format('M j, g:i A') }}</td>
                                <td>{{ $event->estate?->name }}</td>
                                <td>{{ str($event->event_type)->headline() }}</td>
                                <td>{{ $event->visitorPass?->visitor_name ?? '—' }}</td>
                                <td>{{ $event->verified_by }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5">No events found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $events->links() }}</div>
        </section>

        <section class="glass-card p-5">
            <h2 class="section-heading mb-4">Recent OTP deliveries</h2>
            <div class="space-y-3">
                @forelse ($otpEvents as $otp)
                    <div class="theme-panel-soft p-3 text-sm text-slate-300">
                        <p class="font-medium text-white">
                            {{ str($otp->channel)->replace('_', ' ')->headline() }}
                            • {{ str($otp->status)->replace('_', ' ')->headline() }}
                        </p>
                        <p class="mt-1 text-slate-400">
                            {{ $otp->estate?->name }}
                            • {{ $otp->visitorPass?->visitor_name ?? $otp->recipient }}
                            • {{ $otp->created_at->format('M j, g:i A') }}
                        </p>
                    </div>
                @empty
                    <p class="text-sm text-slate-400">No OTP records found.</p>
                @endforelse
            </div>
        </section>
    </div>
@endsection
