<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <title>@yield('title', 'Secure Pass')</title>
        <meta name="description" content="@yield('meta_description', 'Secure Pass is mobile-first access control for gated residential estates.')">
        @include('partials.favicon')
        @include('partials.theme-boot')
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="marketing-body">
        @include('marketing.partials.nav')

        <main>
            @yield('content')
        </main>

        @include('marketing.partials.footer')
    </body>
</html>
