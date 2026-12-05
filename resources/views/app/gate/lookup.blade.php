@extends('layouts.admin')

@section('title', 'Pass lookup — Secure Pass')
@section('heading', 'Pass lookup')

@section('content')
    <section class="glass-card p-5">
        <p class="text-sm text-slate-400">Enter the visitor pass code to pull up full details without scrolling the queue.</p>

        <form method="POST" action="{{ route('app.gate.lookup') }}" class="contact-form mt-4">
            @csrf
            <p class="form-required-note">Required fields are marked with <span class="field-label--required"></span></p>
            <label>
                <span class="field-label--required">Pass code</span>
                <input
                    type="text"
                    name="otp_code"
                    value="{{ old('otp_code', $otpCode) }}"
                    inputmode="numeric"
                    pattern="[0-9]*"
                    maxlength="10"
                    placeholder="e.g. 483921"
                    class="font-mono text-lg tracking-widest"
                    required
                    autofocus
                >
            </label>
            <button type="submit" class="btn-primary">Look up pass</button>
        </form>
    </section>

    @if ($otpCode !== '')
        <section class="glass-card mt-4 p-5">
            @if ($pass)
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p class="text-sm text-slate-400">Visitor</p>
                        <h2 class="section-heading">{{ $pass->visitor_name }}</h2>
                    </div>
                    <div class="admin-actions">
                        @include('app.passes._gate-actions', ['pass' => $pass])
                        <x-action type="view" :href="route('app.passes.show', $pass)" class="btn-secondary" label="View pass" />
                    </div>
                </div>
                <div class="mt-4">
                    @include('app.passes._detail', ['pass' => $pass])
                </div>
            @else
                <h2 class="section-heading">No pass found</h2>
                <p class="mt-2 text-sm text-slate-400">
                    No visitor pass with code <span class="font-mono text-white">{{ $otpCode }}</span> was found for your estate.
                    Check the code and try again.
                </p>
            @endif
        </section>
    @endif
@endsection
