@extends('layouts.admin')

@section('title', 'Set up '.$estate->name.' — Secure Pass')
@section('heading', 'Set up your estate')

@section('content')
    <p class="mb-4 text-sm text-slate-400">
        {{ $estate->name }} is on a {{ $trialDays }}-day trial. Finish these steps so guards and residents can start using Secure Pass.
    </p>

    <ol class="onboarding-steps mb-6">
        @foreach ($steps as $key => $label)
            <li @class([
                'onboarding-steps__item',
                'is-current' => $step === $key,
                'is-done' => array_search($step, array_keys($steps), true) > array_search($key, array_keys($steps), true),
            ])>
                <span class="onboarding-steps__index">{{ $loop->iteration }}</span>
                {{ $label }}
            </li>
        @endforeach
    </ol>

    @if ($step === 'estate')
        <form method="POST" action="{{ route('app.onboarding.estate') }}" class="glass-card contact-form p-5">
            @csrf
            <h2 class="section-heading" style="grid-column: 1 / -1;">Confirm estate details</h2>
            <p class="text-sm text-slate-400" style="grid-column: 1 / -1;">These details appear on invites and gate communications.</p>
            <label>
                <span class="field-label--required">Estate name</span>
                <input type="text" name="name" value="{{ old('name', $estate->name) }}" required>
            </label>
            <label>
                <span class="field-label--required">City</span>
                <input type="text" name="city" value="{{ old('city', $estate->city) }}" required>
            </label>
            <label>
                <span class="field-label--required">State</span>
                <input type="text" name="state" value="{{ old('state', $estate->state) }}" required>
            </label>
            <label>
                <span class="field-label--required">Contact phone</span>
                <input type="text" name="contact_phone" value="{{ old('contact_phone', $estate->contact_phone) }}" required>
            </label>
            <label>
                <span class="field-label--required">Contact email</span>
                <input type="email" name="contact_email" value="{{ old('contact_email', $estate->contact_email) }}" required>
            </label>
            <label>
                <span class="field-label--required">Default OTP channel</span>
                <select name="default_otp_channel" required>
                    @foreach (['whatsapp', 'whatsapp_share', 'sms'] as $channel)
                        <option value="{{ $channel }}" @selected(old('default_otp_channel', $estate->default_otp_channel) === $channel)>{{ str($channel)->replace('_', ' ')->headline() }}</option>
                    @endforeach
                </select>
            </label>
            <label class="auth-check">
                <input type="checkbox" name="whatsapp_enabled" value="1" @checked(old('whatsapp_enabled', $estate->whatsapp_enabled))>
                <span>WhatsApp Business enabled</span>
            </label>
            <label class="auth-check">
                <input type="checkbox" name="allow_resident_whatsapp_share" value="1" @checked(old('allow_resident_whatsapp_share', $estate->allow_resident_whatsapp_share))>
                <span>Allow resident WhatsApp share</span>
            </label>
            <label class="auth-check">
                <input type="checkbox" name="sms_enabled" value="1" @checked(old('sms_enabled', $estate->sms_enabled))>
                <span>SMS add-on enabled</span>
            </label>
            <div style="grid-column: 1 / -1;">
                <button type="submit" class="btn-primary">Save and continue</button>
            </div>
        </form>
    @endif

    @if ($step === 'gates')
        <form method="POST" action="{{ route('app.onboarding.gates') }}" class="glass-card p-5">
            @csrf
            <h2 class="section-heading">Name your gates</h2>
            <p class="mt-2 mb-4 text-sm text-slate-400">Guards will see these names on check-in. Add every active entrance.</p>
            @error('gate_names') <p class="mb-3 text-sm text-rose-200">{{ $message }}</p> @enderror
            <div class="grid gap-3">
                @php
                    $existing = old('gate_names', $gates->pluck('name')->all() ?: ['Main Gate']);
                    while (count($existing) < 3) {
                        $existing[] = '';
                    }
                @endphp
                @foreach ($existing as $index => $name)
                    <label>
                        <span>{{ $index === 0 ? 'Gate 1' : 'Gate '.($index + 1).' (optional)' }}</span>
                        <input type="text" name="gate_names[]" value="{{ $name }}" placeholder="{{ $index === 0 ? 'Main Gate' : 'Vehicle Gate' }}">
                    </label>
                @endforeach
            </div>
            <div class="mt-5">
                <button type="submit" class="btn-primary">Save gates</button>
            </div>
        </form>
    @endif

    @if ($step === 'team')
        <form method="POST" action="{{ route('app.onboarding.team') }}" class="glass-card p-5">
            @csrf
            <h2 class="section-heading">Invite your first team</h2>
            <p class="mt-2 mb-4 text-sm text-slate-400">
                Optional now — they receive an email to create their own password. You can skip and invite later from Users.
            </p>

            @if ($guards->isNotEmpty() || $residents->isNotEmpty())
                <p class="mb-4 text-sm text-slate-300">
                    Already invited:
                    {{ $guards->pluck('email')->merge($residents->pluck('email'))->join(', ') }}
                </p>
            @endif

            <div class="admin-grid-2">
                <fieldset class="theme-panel-soft rounded-2xl p-4">
                    <legend class="font-medium text-white">Guard</legend>
                    <div class="contact-form mt-3" style="grid-template-columns: 1fr;">
                        <label>
                            <span>Name</span>
                            <input type="text" name="guard_name" value="{{ old('guard_name') }}">
                            @error('guard_name') <em>{{ $message }}</em> @enderror
                        </label>
                        <label>
                            <span>Email</span>
                            <input type="email" name="guard_email" value="{{ old('guard_email') }}">
                            @error('guard_email') <em>{{ $message }}</em> @enderror
                        </label>
                        <label>
                            <span>Phone</span>
                            <input type="text" name="guard_phone" value="{{ old('guard_phone') }}">
                        </label>
                        <label>
                            <span>Gate desk</span>
                            <select name="guard_gate">
                                @foreach ($gates as $gate)
                                    <option value="{{ $gate->name }}" @selected(old('guard_gate', $gates->first()?->name) === $gate->name)>{{ $gate->name }}</option>
                                @endforeach
                            </select>
                        </label>
                    </div>
                </fieldset>
                <fieldset class="theme-panel-soft rounded-2xl p-4">
                    <legend class="font-medium text-white">Resident</legend>
                    <div class="contact-form mt-3" style="grid-template-columns: 1fr;">
                        <label>
                            <span>Name</span>
                            <input type="text" name="resident_name" value="{{ old('resident_name') }}">
                            @error('resident_name') <em>{{ $message }}</em> @enderror
                        </label>
                        <label>
                            <span>Email</span>
                            <input type="email" name="resident_email" value="{{ old('resident_email') }}">
                            @error('resident_email') <em>{{ $message }}</em> @enderror
                        </label>
                        <label>
                            <span>Unit</span>
                            <input type="text" name="resident_unit" value="{{ old('resident_unit') }}" placeholder="e.g. B-14">
                        </label>
                        <label>
                            <span>Phone</span>
                            <input type="text" name="resident_phone" value="{{ old('resident_phone') }}">
                        </label>
                    </div>
                </fieldset>
            </div>
            <div class="mt-5 flex flex-wrap gap-3">
                <button type="submit" class="btn-primary">Send invites and continue</button>
            </div>
        </form>
    @endif

    @if ($step === 'billing')
        <section class="glass-card p-5">
            <h2 class="section-heading">Trial and billing</h2>
            <p class="mt-2 text-sm text-slate-300">
                {{ $estate->name }} is on the {{ str($estate->subscription_plan)->headline() }} plan
                ({{ ($estate->billing_interval ?? 'month') === 'year' ? 'annual' : 'monthly' }}).
                @if ($estate->subscriptionPeriodSummary())
                    {{ $estate->subscriptionPeriodSummary() }}.
                @endif
            </p>
            @if ($estate->canSelfServePay())
                <p class="mt-3 text-sm text-slate-400">
                    Monthly {{ $monthlyAmountLabel }} · Annual {{ $annualAmountLabel }} (save {{ $annualDiscountPercent }}%).
                    You can pay now or finish setup and pay from Billing before the trial ends.
                </p>
                <div class="mt-5 flex flex-wrap gap-3">
                    <a href="{{ route('app.billing.show') }}" class="btn-secondary">Open Billing</a>
                    <form method="POST" action="{{ route('app.onboarding.complete') }}">
                        @csrf
                        <button type="submit" class="btn-primary">Finish setup</button>
                    </form>
                </div>
            @else
                <p class="mt-3 text-sm text-slate-400">Enterprise billing is arranged with Secure Pass. You can finish setup now.</p>
                <form method="POST" action="{{ route('app.onboarding.complete') }}" class="mt-5">
                    @csrf
                    <button type="submit" class="btn-primary">Finish setup</button>
                </form>
            @endif
        </section>
    @endif
@endsection
