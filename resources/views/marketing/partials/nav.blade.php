<header class="marketing-nav">
    <div class="marketing-nav__inner">
        <a href="{{ route('home') }}" class="marketing-brand">
            <img src="{{ asset('app_logo_nav.png') }}" alt="Secure Pass" class="marketing-brand__logo">
            <span class="marketing-brand__name">Secure Pass</span>
        </a>

        <nav class="marketing-nav__links" aria-label="Primary">
            <a href="{{ route('features') }}" @class(['is-active' => request()->routeIs('features')])>Features</a>
            <a href="{{ route('pricing') }}" @class(['is-active' => request()->routeIs('pricing')])>Pricing</a>
            <a href="{{ route('contact') }}" @class(['is-active' => request()->routeIs('contact')])>Contact</a>
            {{-- @auth
                <a href="{{ route('app.dashboard') }}">App</a>
            @else
                <a href="{{ route('login') }}">Log in</a>
            @endauth --}}
            <a href="{{ route('demo') }}">Live demo</a>
        </nav>

        <div class="marketing-nav__actions">
            @auth
                <a href="{{ route('app.dashboard') }}" class="btn-primary marketing-nav__cta">
                    <span class="marketing-nav__cta-label">Dashboard</span>
                </a>
                <form method="POST" action="{{ route('logout') }}" class="marketing-nav__auth-form">
                    @csrf
                    <button type="submit" class="btn-secondary marketing-nav__cta marketing-nav__cta--icon" aria-label="Log out">
                        <svg class="marketing-nav__cta-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                        </svg>
                        <span class="marketing-nav__cta-label">Log out</span>
                    </button>
                </form>
            @else
                <a href="{{ route('contact') }}" class="btn-primary marketing-nav__cta">
                    <span class="marketing-nav__cta-label">Request access</span>
                </a>
                <a href="{{ route('login') }}" class="btn-secondary marketing-nav__cta marketing-nav__cta--icon" aria-label="Log in">
                    <svg class="marketing-nav__cta-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"/>
                    </svg>
                    <span class="marketing-nav__cta-label">Log in</span>
                </a>
            @endauth
            @include('partials.theme-toggle', ['variant' => 'nav'])
        </div>
    </div>
    <nav class="marketing-nav__mobile" aria-label="Mobile">
        <a href="{{ route('features') }}" @class(['is-active' => request()->routeIs('features')])>Features</a>
        <a href="{{ route('pricing') }}" @class(['is-active' => request()->routeIs('pricing')])>Pricing</a>
        <a href="{{ route('contact') }}" @class(['is-active' => request()->routeIs('contact')])>Contact</a>
        <a href="{{ route('demo') }}">Live demo</a>
    </nav>
</header>
