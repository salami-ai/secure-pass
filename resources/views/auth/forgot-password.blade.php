@extends('layouts.auth')

@section('title', 'Forgot password — Secure Pass')
@section('heading', 'Reset your password')
@section('support', 'Enter your email and we’ll send a reset link.')

@section('content')
    <form method="POST" action="{{ route('password.email') }}" class="auth-form">
        @csrf
        <p class="form-required-note">Required fields are marked with <span class="field-label--required"></span></p>
        <label>
            <span class="field-label--required">Email</span>
            <input type="email" name="email" value="{{ old('email') }}" required autofocus>
            @error('email') <em>{{ $message }}</em> @enderror
        </label>
        <button type="submit" class="btn-primary w-full">Email reset link</button>
    </form>

    <div class="auth-links">
        <a href="{{ route('login') }}">Back to login</a>
    </div>
@endsection
