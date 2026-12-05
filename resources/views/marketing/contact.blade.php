@extends('layouts.marketing')

@section('title', 'Request access — Secure Pass')
@section('meta_description', 'Request Secure Pass access for your gated estate. We review your request, create your workspace, and invite your estate admin.')

@section('content')
    <section class="page-hero page-hero--features">
        <div class="page-hero__bg" aria-hidden="true">
            <div class="page-hero__orb page-hero__orb--1"></div>
            <div class="page-hero__orb page-hero__orb--2"></div>
        </div>
        <div class="page-hero__inner reveal">
            <div class="page-hero__badge">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>
                Get Started
            </div>
            <h1 class="page-hero__title">Tell us about <span class="text-gradient">your estate.</span></h1>
            <p class="page-hero__support">
                Submit your estate details. Our platform team reviews each request, then creates your workspace and invites you as estate admin.
            </p>
        </div>
    </section>

    <section class="marketing-section">
        <div class="contact-layout">
            <form method="POST" action="{{ route('contact.submit') }}" class="contact-form reveal">
                @csrf
                <input type="hidden" name="source" value="{{ request('plan') ? 'pricing' : 'contact' }}">

                @if (session('status'))
                    <div class="form-status form-status--success">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        {{ session('status') }}
                    </div>
                @endif

                @if (session('error'))
                    <div class="form-status form-status--error">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        {{ session('error') }}
                    </div>
                @endif

                <p class="form-required-note" style="grid-column: 1 / -1;">Required fields are marked with <span class="field-label--required"></span></p>

                <label>
                    <span class="field-label--required">Full name</span>
                    <input type="text" name="name" value="{{ old('name') }}" required>
                    @error('name') <em>{{ $message }}</em> @enderror
                </label>

                <label>
                    <span class="field-label--required">Work email</span>
                    <input type="email" name="email" value="{{ old('email') }}" required>
                    @error('email') <em>{{ $message }}</em> @enderror
                </label>

                <label>
                    <span class="field-label--required">Phone / WhatsApp</span>
                    <input type="text" name="phone" value="{{ old('phone') }}" placeholder="e.g. 0809 123 4567" required>
                    @error('phone') <em>{{ $message }}</em> @enderror
                </label>

                <label>
                    <span class="field-label--required">Estate name</span>
                    <input type="text" name="estate_name" value="{{ old('estate_name') }}" required>
                    @error('estate_name') <em>{{ $message }}</em> @enderror
                </label>

                <label>
                    <span class="field-label--required">City</span>
                    <input type="text" name="city" value="{{ old('city') }}" required>
                    @error('city') <em>{{ $message }}</em> @enderror
                </label>

                <label>
                    <span class="field-label--required">State</span>
                    <input type="text" name="state" value="{{ old('state') }}" required>
                    @error('state') <em>{{ $message }}</em> @enderror
                </label>

                <label>
                    <span>Approximate units</span>
                    <input type="number" name="units" min="1" value="{{ old('units') }}" placeholder="e.g. 120">
                    @error('units') <em>{{ $message }}</em> @enderror
                </label>

                <label>
                    <span class="field-label--required">Plan interest</span>
                    <select name="requested_plan" required>
                        @foreach (['starter', 'growth', 'enterprise'] as $plan)
                            <option value="{{ $plan }}" @selected(old('requested_plan', $selectedPlan ?? 'growth') === $plan)>
                                {{ str($plan)->headline() }}
                            </option>
                        @endforeach
                    </select>
                    @error('requested_plan') <em>{{ $message }}</em> @enderror
                </label>

                <label>
                    <span class="field-label--required">Billing</span>
                    <select name="requested_billing_interval" required>
                        <option value="month" @selected(old('requested_billing_interval', $selectedInterval ?? 'month') === 'month')>Monthly</option>
                        <option value="year" @selected(old('requested_billing_interval', $selectedInterval ?? 'month') === 'year')>Annual (10% off)</option>
                    </select>
                    @error('requested_billing_interval') <em>{{ $message }}</em> @enderror
                </label>

                <label class="auth-check" style="grid-column: 1 / -1; align-self: end;">
                    <input type="checkbox" name="wants_sms_addon" value="1" @checked(old('wants_sms_addon'))>
                    <span>I'm interested in the optional SMS add-on</span>
                </label>

                <label class="auth-check" style="grid-column: 1 / -1;">
                    <input type="checkbox" name="privacy_consent" value="1" required @checked(old('privacy_consent'))>
                    <span>
                        I agree to the
                        <a href="{{ route('terms') }}">Terms of Service</a>
                        and
                        <a href="{{ route('privacy') }}">Privacy Policy</a>
                    </span>
                </label>
                @error('privacy_consent') <em style="grid-column: 1 / -1;">{{ $message }}</em> @enderror

                <label class="contact-form__full">
                    <span>Anything else we should know?</span>
                    <textarea name="message" rows="5" placeholder="Gate count, current visitor process, WhatsApp Business availability...">{{ old('message') }}</textarea>
                    @error('message') <em>{{ $message }}</em> @enderror
                </label>

                <button type="submit" class="btn-primary btn-glow contact-form__submit">
                    Submit access request
                    <svg class="btn-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3"/></svg>
                </button>
            </form>

            <aside class="contact-aside reveal">
                <div class="contact-aside__icon">
                    <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
                <h2>What happens next</h2>
                <ol>
                    <li>
                        <strong>Confirmation</strong>
                        <span>You get an email confirming we received the request.</span>
                    </li>
                    <li>
                        <strong>Review</strong>
                        <span>Secure Pass reviews your estate size and gate setup.</span>
                    </li>
                    <li>
                        <strong>Workspace creation</strong>
                        <span>On approval, we create your estate and invite you as estate admin.</span>
                    </li>
                    <li>
                        <strong>Setup</strong>
                        <span>You set a password, then a short walkthrough covers gates, team invites, and billing.</span>
                    </li>
                </ol>
                <a href="{{ route('demo') }}" class="btn-secondary">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"/><path stroke-linecap="round" stroke-linejoin="round" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    Preview the ops demo
                </a>
            </aside>
        </div>
    </section>
@endsection
