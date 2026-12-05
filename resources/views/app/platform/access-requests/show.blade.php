@extends('layouts.admin')

@section('title', $accessRequest->estate_name.' — Access request')
@section('heading', 'Review access request')

@section('content')
    <div class="mb-4">
        <a href="{{ route('app.platform.access-requests.index') }}" class="btn-secondary">Back to requests</a>
    </div>

    <div class="admin-grid-2">
        <section class="glass-card p-5">
            <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="section-heading">{{ $accessRequest->estate_name }}</h2>
                    <p class="mt-1 text-sm text-slate-400">Submitted {{ $accessRequest->created_at->format('M j, Y g:i A') }}</p>
                </div>
                <span @class([
                    'pass-status-pill',
                    'pass-status-pill--pending' => $accessRequest->status === 'pending',
                    'pass-status-pill--approved' => $accessRequest->status === 'approved',
                    'pass-status-pill--expired' => $accessRequest->status === 'rejected',
                ])>
                    {{ str($accessRequest->status)->headline() }}
                </span>
            </div>

            <div class="grid gap-2 text-sm text-slate-300">
                <p><span class="text-slate-500">Contact:</span> {{ $accessRequest->contact_name }}</p>
                <p><span class="text-slate-500">Email:</span> {{ $accessRequest->contact_email }}</p>
                <p><span class="text-slate-500">Phone:</span> {{ $accessRequest->contact_phone ?: '—' }}</p>
                <p><span class="text-slate-500">Location:</span> {{ $accessRequest->city }}, {{ $accessRequest->state }}</p>
                <p><span class="text-slate-500">Units:</span> {{ $accessRequest->approximate_units ? number_format($accessRequest->approximate_units) : '—' }}</p>
                <p><span class="text-slate-500">Plan interest:</span> {{ str($accessRequest->requested_plan)->headline() }}
                    · {{ $accessRequest->requested_billing_interval === 'year' ? 'Annual' : 'Monthly' }}</p>
                <p><span class="text-slate-500">SMS add-on:</span> {{ $accessRequest->wants_sms_addon ? 'Requested' : 'No' }}</p>
                <p><span class="text-slate-500">Source:</span> {{ str($accessRequest->source ?? 'contact')->headline() }}</p>
                @if ($accessRequest->message)
                    <p><span class="text-slate-500">Message:</span> {{ $accessRequest->message }}</p>
                @endif
                @if ($accessRequest->reviewed_at)
                    <p><span class="text-slate-500">Reviewed:</span> {{ $accessRequest->reviewed_at->format('M j, Y g:i A') }} by {{ $accessRequest->reviewer?->name ?? '—' }}</p>
                @endif
                @if ($accessRequest->admin_notes)
                    <p><span class="text-slate-500">Admin notes:</span> {{ $accessRequest->admin_notes }}</p>
                @endif
                @if ($accessRequest->estate)
                    <p><span class="text-slate-500">Estate:</span> <a href="{{ route('app.estates.show', $accessRequest->estate) }}">{{ $accessRequest->estate->name }}</a></p>
                @endif
                @if ($accessRequest->estateAdmin)
                    <p><span class="text-slate-500">Estate admin:</span> <a href="{{ route('app.users.show', $accessRequest->estateAdmin) }}">{{ $accessRequest->estateAdmin->name }}</a></p>
                @endif
            </div>
        </section>

        <section class="glass-card p-5">
            @if ($accessRequest->isPending())
                <h2 class="section-heading mb-3">Approve & onboard</h2>
                <p class="mb-4 text-sm text-slate-400">This creates the estate on trial and invites {{ $accessRequest->contact_email }} as estate admin.</p>

                <form method="POST" action="{{ route('app.platform.access-requests.approve', $accessRequest) }}" class="contact-form">
                    @csrf
                    <label>
                        <span class="field-label--required">Plan</span>
                        <select name="subscription_plan" required>
                            @foreach (['starter', 'growth', 'enterprise'] as $plan)
                                <option value="{{ $plan }}" @selected(old('subscription_plan', $accessRequest->requested_plan) === $plan)>
                                    {{ str($plan)->headline() }}
                                </option>
                            @endforeach
                        </select>
                    </label>
                    <label>
                        <span class="field-label--required">Billing</span>
                        <select name="billing_interval" required>
                            <option value="month" @selected(old('billing_interval', $accessRequest->requested_billing_interval ?? 'month') === 'month')>Monthly</option>
                            <option value="year" @selected(old('billing_interval', $accessRequest->requested_billing_interval ?? 'month') === 'year')>Annual (10% off)</option>
                        </select>
                    </label>
                    <label>
                        <span class="field-label--required">Max units</span>
                        <input type="number" name="max_units" min="1" value="{{ old('max_units', $accessRequest->approximate_units ?: match($accessRequest->requested_plan) { 'starter' => 80, 'enterprise' => 1000, default => 250 }) }}" required>
                    </label>
                    <label class="contact-form__full">
                        <span>Internal notes</span>
                        <textarea name="admin_notes" rows="3">{{ old('admin_notes') }}</textarea>
                    </label>
                    <button type="submit" class="btn-primary">Approve & create estate</button>
                </form>

                <hr class="my-6 border-white/10">

                <h2 class="section-heading mb-3">Reject request</h2>
                <form method="POST" action="{{ route('app.platform.access-requests.reject', $accessRequest) }}" class="contact-form" onsubmit="return confirm('Reject this access request?')">
                    @csrf
                    <label class="contact-form__full">
                        <span>Reason shared with applicant</span>
                        <textarea name="admin_notes" rows="3" placeholder="Optional note included in the rejection email">{{ old('admin_notes') }}</textarea>
                    </label>
                    <button type="submit" class="btn-secondary">Reject request</button>
                </form>
            @else
                <h2 class="section-heading mb-3">Decision complete</h2>
                <p class="text-sm text-slate-400">
                    This request was {{ $accessRequest->status }}
                    @if ($accessRequest->reviewed_at)
                        on {{ $accessRequest->reviewed_at->format('M j, Y g:i A') }}
                    @endif
                    .
                </p>
                @if ($accessRequest->estate)
                    <div class="mt-4 space-y-3">
                        @if ($accessRequest->estateAdmin && ! $accessRequest->estateAdmin->hasSetPassword())
                            <p class="text-sm text-slate-300">Waiting for {{ $accessRequest->contact_email }} to create a password from the invite email.</p>
                            <form method="POST" action="{{ route('app.users.resend-invitation', $accessRequest->estateAdmin) }}">
                                @csrf
                                <button type="submit" class="btn-secondary">Resend password invite</button>
                            </form>
                        @elseif ($accessRequest->estate && ! $accessRequest->estate->hasCompletedOnboarding())
                            <p class="text-sm text-slate-300">Password is set. Estate admin is on the {{ str($accessRequest->estate->onboarding_step)->headline() }} setup step.</p>
                        @else
                            <p class="text-sm text-slate-300">Onboarding is complete. The estate workspace is live.</p>
                        @endif
                    </div>
                    <div class="mt-4 admin-actions">
                        <x-action type="view" :href="route('app.estates.show', $accessRequest->estate)" class="btn-primary" label="View estate" />
                        @if ($accessRequest->estateAdmin)
                            <x-action type="view" :href="route('app.users.show', $accessRequest->estateAdmin)" class="btn-secondary" label="View admin user" />
                        @endif
                    </div>
                @endif
            @endif
        </section>
    </div>
@endsection
