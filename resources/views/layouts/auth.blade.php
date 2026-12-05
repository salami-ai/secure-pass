<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <title>@yield('title', 'Secure Pass')</title>
        @include('partials.favicon')
        @include('partials.theme-boot')
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body>
        @include('partials.theme-toggle')
        <div class="auth-bg" aria-hidden="true">
            <div class="auth-bg__orb auth-bg__orb--1"></div>
            <div class="auth-bg__orb auth-bg__orb--2"></div>
            <div class="auth-bg__grid"></div>
        </div>
        <div class="app-shell auth-shell">
            <div class="auth-card reveal">
                <a href="{{ route('home') }}" class="auth-brand">
                    <img src="{{ asset('app_logo_nav.png') }}" alt="Secure Pass" class="auth-brand__logo">
                    Secure Pass
                </a>
                <h1 class="auth-title">@yield('heading')</h1>
                <p class="auth-support">@yield('support')</p>

                @if (session('status'))
                    <div class="form-status form-status--success mb-4">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        {{ session('status') }}
                    </div>
                @endif

                @yield('content')
            </div>
            <p class="auth-legal">
                <a href="{{ route('terms') }}">Terms</a>
                ·
                <a href="{{ route('privacy') }}">Privacy</a>
            </p>
        </div>
    </body>
</html>
