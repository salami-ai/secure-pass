@php $isEdit = isset($managedUser); @endphp

<div class="contact-form">
    <p class="form-required-note">Required fields are marked with <span class="field-label--required"></span></p>

    @unless ($isEdit)
        <p class="text-sm text-slate-400">
            The user will receive an email with a link to create their own password and complete registration.
        </p>
    @endunless
    <label>
        <span class="field-label--required">Name</span>
        <input type="text" name="name" value="{{ old('name', $managedUser->name ?? '') }}" required>
        @error('name') <em>{{ $message }}</em> @enderror
    </label>
    <label>
        <span class="field-label--required">Email</span>
        <input type="email" name="email" value="{{ old('email', $managedUser->email ?? '') }}" required>
        @error('email') <em>{{ $message }}</em> @enderror
    </label>
    <label>
        <span>Phone</span>
        <input type="text" name="phone" value="{{ old('phone', $managedUser->phone ?? '') }}">
    </label>
    <label>
        <span>Unit / desk</span>
        <input type="text" name="unit_number" value="{{ old('unit_number', $managedUser->unit_number ?? '') }}">
    </label>
    @php
        $selectedRole = old('role', $managedUser->role ?? 'resident');
        $occupiesUnit = old('occupies_unit', $managedUser->occupies_unit ?? in_array($selectedRole, ['resident', 'estate_admin'], true));
    @endphp
    @unless ($selectedRole === 'platform_admin')
        <label class="auth-check">
            <input type="checkbox" name="occupies_unit" value="1" @checked($occupiesUnit || $selectedRole === 'resident')>
            <span>Occupies a unit and should pay security levies</span>
        </label>
    @endunless
    <label>
        <span class="field-label--required">Role</span>
        <select name="role" required>
            @foreach ($roles as $role)
                <option value="{{ $role }}" @selected(old('role', $managedUser->role ?? 'resident') === $role)>{{ str($role)->headline() }}</option>
            @endforeach
        </select>
    </label>
    @if (auth()->user()->isPlatformAdmin())
        <label>
            <span>Estate <span class="field-hint">(required unless platform admin)</span></span>
            <select name="estate_id">
                <option value="">None (platform admin)</option>
                @foreach ($estates as $estate)
                    <option value="{{ $estate->id }}" @selected(old('estate_id', $managedUser->estate_id ?? '') == $estate->id)>{{ $estate->name }}</option>
                @endforeach
            </select>
            @error('estate_id') <em>{{ $message }}</em> @enderror
        </label>
    @endif
    <label>
        <span class="field-label--required">Preferred OTP channel</span>
        <select name="preferred_otp_channel" required>
            @foreach (['whatsapp', 'whatsapp_share', 'sms'] as $channel)
                <option value="{{ $channel }}" @selected(old('preferred_otp_channel', $managedUser->preferred_otp_channel ?? 'whatsapp') === $channel)>{{ str($channel)->replace('_', ' ')->headline() }}</option>
            @endforeach
        </select>
    </label>
    <label>
        <span>WhatsApp number</span>
        <input type="text" name="whatsapp_number" value="{{ old('whatsapp_number', $managedUser->whatsapp_number ?? '') }}">
    </label>
</div>
