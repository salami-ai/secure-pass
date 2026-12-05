<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <title>@yield('title', config('app.name', 'Secure Pass'))</title>
        @include('partials.favicon')
        @include('partials.theme-boot')
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body>
        @include('partials.theme-toggle')
        <div class="app-shell mx-auto flex min-h-screen max-w-lg flex-col px-4 pb-10 pt-6">
            <header class="mb-6 flex items-center justify-between gap-3 pr-28">
                <a href="{{ route('app.dashboard') }}" class="text-sm font-semibold uppercase tracking-[0.24em] text-brand-100/80">
                    Secure Pass
                </a>
                @hasSection('header_action')
                    <div>@yield('header_action')</div>
                @endif
            </header>

            @if (session('error'))
                <div class="mb-4 rounded-2xl border border-rose-400/30 bg-rose-500/10 px-4 py-3 text-sm text-rose-100">
                    {{ session('error') }}
                </div>
            @endif

            @if (session('status'))
                <div class="mb-4 rounded-2xl border border-emerald-400/30 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-100">
                    {{ session('status') }}
                </div>
            @endif

            @yield('content')
        </div>
    </body>
</html>
