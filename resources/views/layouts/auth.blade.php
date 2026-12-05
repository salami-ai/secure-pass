<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <title>@yield('title', 'Secure Pass')</title>
        @include('partials.theme-boot')
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body>
        @include('partials.theme-toggle')
        <div class="app-shell auth-shell">
            <div class="auth-card">
                <a href="{{ route('home') }}" class="auth-brand">Secure Pass</a>
                <h1 class="auth-title">@yield('heading')</h1>
                <p class="auth-support">@yield('support')</p>

                @if (session('status'))
                    <div class="form-status mb-4">{{ session('status') }}</div>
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
