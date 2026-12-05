@extends('layouts.admin')

@section('title', $pass->visitor_name.' — Secure Pass')
@section('heading', $pass->visitor_name)

@section('content')
    <div class="mb-4 flex justify-end">
        <a href="{{ route('resident.passes.index') }}" class="btn-secondary">Back to WhatsApp share</a>
    </div>

    <div class="glass-card p-5">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="grid gap-2 text-sm text-slate-300">
                <p><span class="text-slate-500">Estate:</span> {{ $pass->estate->name }}</p>
                <p><span class="text-slate-500">Host:</span> {{ $resident->name }}</p>
                <p><span class="text-slate-500">Purpose:</span> {{ $pass->visit_purpose }}</p>
                <p><span class="text-slate-500">Phone:</span> {{ $pass->visitor_phone }}</p>
                <p><span class="text-slate-500">Arrival:</span> {{ $pass->scheduled_for?->format('D, M j • g:i A') }}</p>
                <p><span class="text-slate-500">Entry:</span> {{ str($pass->entry_method)->headline() }}</p>
                @if ($pass->plate_number)
                    <p><span class="text-slate-500">Vehicle:</span> {{ $pass->vehicle_color }} {{ $pass->vehicle_make }} • {{ $pass->plate_number }}</p>
                @endif
                @if ($pass->notes)
                    <p><span class="text-slate-500">Notes:</span> {{ $pass->notes }}</p>
                @endif
                <p>
                    <span class="text-slate-500">Status:</span>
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
                </p>
            </div>
        </div>
    </div>

    <section class="glass-card mt-4 p-5">
        <h2 class="section-heading">Share without SMS cost</h2>
        <p class="mt-1 text-sm text-slate-400">Send this pass on WhatsApp</p>

        @if (! $pass->isOpenForHostChanges())
            <p class="mt-3 text-sm text-slate-300">
                This visitor has already been checked in (or the pass is closed), so WhatsApp sharing is no longer available.
            </p>
        @elseif ($pass->estate->allow_resident_whatsapp_share)
            <p class="mt-3 text-sm text-slate-300">
                Secure Pass prepares a one-time code and opens WhatsApp with a ready-made message.
                You send it from your own WhatsApp to the visitor.
            </p>
            <form method="POST" action="{{ route('resident.passes.share-whatsapp', $pass) }}" class="mt-5">
                @csrf
                <x-action type="share" as="button" class="btn-primary" label="Share pass on WhatsApp" />
            </form>
            <p class="mt-3 text-xs text-slate-500">
                This uses resident WhatsApp share mode. No SMS provider charge is billed to the estate.
            </p>
        @else
            <p class="mt-3 text-sm text-amber-100">
                WhatsApp sharing is disabled for this estate. Ask the estate admin to enable resident WhatsApp share,
                or turn on the SMS add-on.
            </p>
        @endif
    </section>

    @if ($pass->latestOtpVerification)
        <section class="glass-card mt-4 p-5">
            <h2 class="section-heading mb-4">Latest OTP activity</h2>
            <div class="grid gap-2 text-sm text-slate-300">
                <p><span class="text-slate-500">Channel:</span> {{ str($pass->latestOtpVerification->channel)->replace('_', ' ')->headline() }}</p>
                <p><span class="text-slate-500">Status:</span> {{ str($pass->latestOtpVerification->status)->replace('_', ' ')->headline() }}</p>
                <p><span class="text-slate-500">Expires:</span> {{ optional($pass->latestOtpVerification->expires_at)->format('g:i A') ?? '—' }}</p>
            </div>
        </section>
    @endif
@endsection
