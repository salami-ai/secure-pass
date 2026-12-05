@php
    $isEdit = isset($estate);
@endphp

<div class="contact-form">
    <p class="form-required-note">Required fields are marked with <span class="field-label--required"></span></p>

    <label>
        <span class="field-label--required">Estate name</span>
        <input type="text" name="name" value="{{ old('name', $estate->name ?? '') }}" required>
        @error('name') <em>{{ $message }}</em> @enderror
    </label>
    <label>
        <span class="field-label--required">City</span>
        <input type="text" name="city" value="{{ old('city', $estate->city ?? '') }}" required>
        @error('city') <em>{{ $message }}</em> @enderror
    </label>
    <label>
        <span class="field-label--required">State</span>
        <input type="text" name="state" value="{{ old('state', $estate->state ?? '') }}" required>
        @error('state') <em>{{ $message }}</em> @enderror
    </label>
    <label>
        <span class="field-label--required">Contact phone</span>
        <input type="text" name="contact_phone" value="{{ old('contact_phone', $estate->contact_phone ?? '') }}" required>
        @error('contact_phone') <em>{{ $message }}</em> @enderror
    </label>
    <label>
        <span class="field-label--required">Contact email</span>
        <input type="email" name="contact_email" value="{{ old('contact_email', $estate->contact_email ?? '') }}" required>
        @error('contact_email') <em>{{ $message }}</em> @enderror
    </label>
    @if (auth()->user()->isPlatformAdmin())
    <label>
        <span class="field-label--required">Plan</span>
        <select name="subscription_plan" required>
            @foreach (['starter', 'growth', 'enterprise'] as $plan)
                <option value="{{ $plan }}" @selected(old('subscription_plan', $estate->subscription_plan ?? 'growth') === $plan)>{{ str($plan)->headline() }}</option>
            @endforeach
        </select>
    </label>
    <label>
        <span class="field-label--required">Billing</span>
        <select name="billing_interval" required>
            <option value="month" @selected(old('billing_interval', $estate->billing_interval ?? 'month') === 'month')>Monthly</option>
            <option value="year" @selected(old('billing_interval', $estate->billing_interval ?? 'month') === 'year')>Annual (10% off)</option>
        </select>
    </label>
    <label>
        <span class="field-label--required">Status</span>
        <select name="subscription_status" required>
            @foreach (['trial', 'active', 'suspended', 'cancelled'] as $status)
                <option value="{{ $status }}" @selected(old('subscription_status', $estate->subscription_status ?? 'trial') === $status)>{{ str($status)->headline() }}</option>
            @endforeach
        </select>
    </label>
    <label>
        <span class="field-label--required">Max units</span>
        <input type="number" name="max_units" min="1" value="{{ old('max_units', $estate->max_units ?? 100) }}" required>
        @error('max_units') <em>{{ $message }}</em> @enderror
    </label>
    <label>
        <span>Period ends</span>
        <input type="date" name="subscription_renews_at" value="{{ old('subscription_renews_at', optional($estate->subscription_renews_at ?? null)->format('Y-m-d')) }}">
        @error('subscription_renews_at') <em>{{ $message }}</em> @enderror
    </label>
    @endif
    <label>
        <span class="field-label--required">Default OTP channel</span>
        <select name="default_otp_channel" required>
            @foreach (['whatsapp', 'whatsapp_share', 'sms'] as $channel)
                <option value="{{ $channel }}" @selected(old('default_otp_channel', $estate->default_otp_channel ?? 'whatsapp') === $channel)>{{ str($channel)->replace('_', ' ')->headline() }}</option>
            @endforeach
        </select>
    </label>
    @if (auth()->user()->isPlatformAdmin())
    <label>
        <span class="field-label--required">SMS billing status</span>
        <select name="sms_billing_status" required>
            @foreach (['disabled', 'active', 'past_due'] as $status)
                <option value="{{ $status }}" @selected(old('sms_billing_status', $estate->sms_billing_status ?? 'disabled') === $status)>{{ str($status)->headline() }}</option>
            @endforeach
        </select>
    </label>
    @endif
    <label class="auth-check">
        <input type="checkbox" name="whatsapp_enabled" value="1" @checked(old('whatsapp_enabled', $estate->whatsapp_enabled ?? true))>
        <span>WhatsApp Business enabled</span>
    </label>
    <label class="auth-check">
        <input type="checkbox" name="allow_resident_whatsapp_share" value="1" @checked(old('allow_resident_whatsapp_share', $estate->allow_resident_whatsapp_share ?? true))>
        <span>Allow resident WhatsApp share</span>
    </label>
    <label class="auth-check">
        <input type="checkbox" name="sms_enabled" value="1" @checked(old('sms_enabled', $estate->sms_enabled ?? false))>
        <span>SMS add-on enabled</span>
    </label>
    <p class="mt-4 text-sm font-medium text-slate-200">Resident levy Paystack</p>
    <p class="text-xs text-slate-500">These keys receive security fee payments for this estate. They are separate from Secure Pass subscription billing.</p>
    <label>
        <span>Paystack public key</span>
        <input type="text" name="paystack_public_key" value="{{ old('paystack_public_key', $estate->paystack_public_key ?? '') }}" placeholder="pk_live_… or pk_test_…" autocomplete="off">
        @error('paystack_public_key') <em>{{ $message }}</em> @enderror
    </label>
    <label>
        <span>Paystack secret key</span>
        <input type="password" name="paystack_secret_key" value="" autocomplete="new-password" placeholder="{{ $isEdit && filled($estate->paystack_secret_key) ? 'Saved — leave blank to keep' : 'sk_live_… or sk_test_…' }}">
        @error('paystack_secret_key') <em>{{ $message }}</em> @enderror
    </label>
</div>
