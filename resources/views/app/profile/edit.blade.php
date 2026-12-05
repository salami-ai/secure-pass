@extends('layouts.admin')

@section('title', 'Profile — Secure Pass')
@section('heading', 'Profile')

@section('content')
    <div class="admin-grid-2">
        <form method="POST" action="{{ route('app.profile.update') }}" class="glass-card p-5 contact-form">
            @csrf
            @method('PUT')
            <h2 class="section-heading">Account details</h2>
            <p class="form-required-note">Required fields are marked with <span class="field-label--required"></span></p>
            <label>
                <span class="field-label--required">Name</span>
                <input type="text" name="name" value="{{ old('name', $user->name) }}" required>
                @error('name') <em>{{ $message }}</em> @enderror
            </label>
            <label>
                <span class="field-label--required">Email</span>
                <input type="email" name="email" value="{{ old('email', $user->email) }}" required>
                @error('email') <em>{{ $message }}</em> @enderror
            </label>
            <label>
                <span>Phone</span>
                <input type="text" name="phone" value="{{ old('phone', $user->phone) }}">
            </label>
            <label>
                <span>Unit number</span>
                <input type="text" name="unit_number" value="{{ old('unit_number', $user->unit_number) }}">
            </label>
            <label>
                <span class="field-label--required">Preferred OTP channel</span>
                <select name="preferred_otp_channel" required>
                    @foreach (['whatsapp', 'whatsapp_share', 'sms'] as $channel)
                        <option value="{{ $channel }}" @selected(old('preferred_otp_channel', $user->preferred_otp_channel) === $channel)>
                            {{ str($channel)->replace('_', ' ')->headline() }}
                        </option>
                    @endforeach
                </select>
            </label>
            <label>
                <span>WhatsApp number</span>
                <input type="text" name="whatsapp_number" value="{{ old('whatsapp_number', $user->whatsapp_number) }}">
            </label>
            <button type="submit" class="btn-primary">Save profile</button>
        </form>

        <form method="POST" action="{{ route('app.profile.password') }}" class="glass-card p-5 contact-form">
            @csrf
            @method('PUT')
            <h2 class="section-heading">Change password</h2>
            <p class="form-required-note">Required fields are marked with <span class="field-label--required"></span></p>
            <label>
                <span class="field-label--required">Current password</span>
                <input type="password" name="current_password" required>
                @error('current_password') <em>{{ $message }}</em> @enderror
            </label>
            <label>
                <span class="field-label--required">New password</span>
                <input type="password" name="password" required>
                @error('password') <em>{{ $message }}</em> @enderror
            </label>
            <label>
                <span class="field-label--required">Confirm password</span>
                <input type="password" name="password_confirmation" required>
            </label>
            <div >
                
            </div>
            <button type="submit" class="btn-primary">Update password</button>
        </form>
    </div>
@endsection
