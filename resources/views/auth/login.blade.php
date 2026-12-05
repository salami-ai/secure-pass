@extends('layouts.auth')

@section('title', 'Log in — Secure Pass')
@section('heading', 'Welcome back')
@section('support', 'Sign in to manage visitor passes, estates, and gate access.')

@section('content')
    <form method="POST" action="{{ route('login') }}" class="auth-form">
        @csrf
        <p class="form-required-note">Required fields are marked with <span class="field-label--required"></span></p>
        <label>
            <span class="field-label--required">Email</span>
            <input type="email" name="email" value="{{ old('email') }}" required autofocus>
            @error('email') <em>{{ $message }}</em> @enderror
        </label>
        <label>
            <span class="field-label--required">Password</span>
            <input type="password" name="password" required>
            @error('password') <em>{{ $message }}</em> @enderror
        </label>
        <label class="auth-check">
            <input type="checkbox" name="remember">
            <span>Remember me</span>
        </label>
        <button type="submit" class="btn-primary w-full">Log in</button>
    </form>

    <div class="auth-links">
        <a href="{{ route('password.request') }}">Forgot password?</a>
        <p class="text-sm text-slate-400">Need access? Ask your estate admin to send an invite. If you were invited, create your password from that email first — or use Forgot password to resend it.</p>
    </div>
@endsection
