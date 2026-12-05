@extends('layouts.admin')

@section('title', $estate->name.' — Secure Pass')
@section('heading', $estate->name)

@section('content')
    <div class="glass-card p-5">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="text-sm text-slate-400">{{ $estate->city }}, {{ $estate->state }}</p>
                <p class="mt-2 text-sm text-slate-300">
                    {{ str($estate->subscription_plan)->headline() }} • {{ str($estate->subscription_status)->headline() }}
                    @if ($estate->subscriptionPeriodSummary())
                        • {{ $estate->subscriptionPeriodSummary() }}
                    @endif
                </p>
            </div>
            <div class="admin-actions">
                <x-action type="edit" :href="route('app.estates.edit', $estate)" class="btn-secondary" />
                @if (auth()->user()->isPlatformAdmin())
                    <form method="POST" action="{{ route('app.estates.destroy', $estate) }}" onsubmit="return confirm('Delete this estate?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn-secondary">Delete</button>
                    </form>
                @endif
            </div>
        </div>
        <div class="mt-6 grid gap-3 sm:grid-cols-3 text-sm text-slate-300">
            <p><span class="text-slate-500">Users:</span> {{ $estate->users_count }}</p>
            <p><span class="text-slate-500">Passes:</span> {{ $estate->visitor_passes_count }}</p>
            <p><span class="text-slate-500">Events:</span> {{ $estate->access_events_count }}</p>
            <p><span class="text-slate-500">OTP default:</span> {{ str($estate->default_otp_channel)->replace('_', ' ')->headline() }}</p>
            <p><span class="text-slate-500">SMS add-on:</span> {{ $estate->sms_enabled ? 'On' : 'Off' }}</p>
            <p><span class="text-slate-500">Levy Paystack:</span> {{ $estate->hasPaystackCredentials() ? 'Connected' : 'Not connected' }}</p>
            <p><span class="text-slate-500">Contact:</span> {{ $estate->contact_email }}</p>
            @if ($estate->gates->isNotEmpty())
                <p style="grid-column: 1 / -1;"><span class="text-slate-500">Gates:</span> {{ $estate->gates->pluck('name')->join(', ') }}</p>
            @endif
            @if (! $estate->hasCompletedOnboarding() && auth()->user()->isPlatformAdmin())
                <p style="grid-column: 1 / -1;"><span class="text-slate-500">Onboarding:</span> {{ str($estate->onboarding_step)->headline() }} (in progress)</p>
            @endif
        </div>
    </div>
@endsection
