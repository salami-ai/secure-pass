@extends('layouts.auth')

@section('title', ($isInvitation ? 'Create password' : 'Reset password').' — Secure Pass')
@section('heading', $isInvitation ? 'Create your password' : 'Choose a new password')
@section('support', $isInvitation
    ? 'Finish setting up your Secure Pass account by choosing a password.'
    : 'Set a new password for your Secure Pass account.')

@section('content')
    <form method="POST" action="{{ route('password.store') }}" class="auth-form">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <p class="form-required-note">Required fields are marked with <span class="field-label--required"></span></p>
        <label>
            <span class="field-label--required">Email</span>
            <input type="email" name="email" value="{{ old('email', $email) }}" required>
            @error('email') <em>{{ $message }}</em> @enderror
        </label>
        <label>
            <span class="field-label--required">{{ $isInvitation ? 'Password' : 'New password' }}</span>
            <input type="password" name="password" required>
            @error('password') <em>{{ $message }}</em> @enderror
        </label>
        <label>
            <span class="field-label--required">Confirm password</span>
            <input type="password" name="password_confirmation" required>
        </label>
        <button type="submit" class="btn-primary w-full">
            {{ $isInvitation ? 'Create password' : 'Reset password' }}
        </button>
    </form>
@endsection
