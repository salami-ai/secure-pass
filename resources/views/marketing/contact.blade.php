@extends('layouts.marketing')

@section('title', 'Request access — Secure Pass')
@section('meta_description', 'Request Secure Pass access for your gated estate. We review your request, create your workspace, and invite your estate admin.')

@section('content')
    <section class="page-hero">
        <div class="page-hero__inner reveal">
            <p class="section-kicker">Request access</p>
            <h1 class="page-hero__title">Tell us about your estate.</h1>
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
                    <div class="form-status">{{ session('status') }}</div>
                @endif

                @if (session('error'))
                    <div class="mb-2 rounded-xl border border-rose-400/30 bg-rose-500/10 px-3 py-2 text-sm text-rose-100">{{ session('error') }}</div>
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
                    <span>I’m interested in the optional SMS add-on</span>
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

                <button type="submit" class="btn-primary contact-form__submit">Submit access request</button>
            </form>

            <aside class="contact-aside reveal">
                <h2>What happens next</h2>
                <ol>
                    <li>You get an email confirming we received the request.</li>
                    <li>Secure Pass reviews your estate size and gate setup.</li>
                    <li>On approval, we create your estate and invite you as estate admin.</li>
                    <li>You set a password, then a short setup walkthrough covers gates, team invites, and billing.</li>
                </ol>
                <a href="{{ route('demo') }}" class="btn-secondary">Preview the ops demo</a>
            </aside>
        </div>
    </section>
@endsection
