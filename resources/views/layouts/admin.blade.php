<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <title>@yield('title', 'Secure Pass App')</title>
        @include('partials.favicon')
        @include('partials.theme-boot')
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body>
        <div class="app-shell admin-shell" data-admin-shell>
            <div class="admin-nav-backdrop" data-admin-nav-backdrop hidden></div>

            <aside class="admin-sidebar" id="admin-sidebar">
                <div class="admin-sidebar__top">
                    <a href="{{ auth()->user()->isPlatformAdmin() ? route('app.platform.overview') : route('app.dashboard') }}" class="marketing-brand">
                        <img src="{{ asset('app_logo_nav.png') }}" alt="Secure Pass" class="marketing-brand__logo">
                        <span class="marketing-brand__name">Secure Pass</span>
                    </a>
                    <div class="admin-sidebar__actions">
                        @include('partials.theme-toggle', ['variant' => 'nav'])
                        <button
                            type="button"
                            class="admin-nav-toggle"
                            data-admin-nav-toggle
                            aria-controls="admin-sidebar-panel"
                            aria-expanded="false"
                            aria-label="Open menu"
                        >
                            <span class="admin-nav-toggle__bars" aria-hidden="true"></span>
                            <span class="admin-nav-toggle__label" data-admin-nav-label>Menu</span>
                        </button>
                    </div>
                </div>

                <div class="admin-sidebar__panel" id="admin-sidebar-panel" data-admin-nav-panel>
                    <nav class="admin-nav">
                        @if (auth()->user()->isPlatformAdmin())
                            <a href="{{ route('app.platform.overview') }}" @class(['is-active' => request()->routeIs('app.platform.overview') || request()->routeIs('app.dashboard')])>
                                Overview
                            </a>
                            <a href="{{ route('app.platform.subscriptions') }}" @class(['is-active' => request()->routeIs('app.platform.subscriptions*')])>
                                Subscriptions
                            </a>
                            <a href="{{ route('app.platform.activity') }}" @class(['is-active' => request()->routeIs('app.platform.activity')])>
                                Activity
                            </a>
                            <a href="{{ route('app.audit.index') }}" @class(['is-active' => request()->routeIs('app.audit.*')])>
                                Audit trail
                            </a>
                            <a href="{{ route('app.platform.access-requests.index') }}" @class(['is-active' => request()->routeIs('app.platform.access-requests*')])>
                                Access requests
                                @php($pendingAccessRequests = \App\Models\EstateAccessRequest::query()->where('status', 'pending')->count())
                                @if ($pendingAccessRequests > 0)
                                    <span class="admin-nav__count">{{ $pendingAccessRequests }}</span>
                                @endif
                            </a>
                            <a href="{{ route('app.platform.support') }}" @class(['is-active' => request()->routeIs('app.platform.support')])>
                                Support
                            </a>
                            <a href="{{ route('app.estates.index') }}" @class(['is-active' => request()->routeIs('app.estates.*')])>Estates</a>
                            <a href="{{ route('app.users.index') }}" @class(['is-active' => request()->routeIs('app.users.*')])>Users</a>
                            <a href="{{ route('app.passes.index') }}" @class(['is-active' => request()->routeIs('app.passes.*')])>Visitor passes</a>
                        @else
                            <a href="{{ route('app.dashboard') }}" @class(['is-active' => request()->routeIs('app.dashboard')])>
                                @if (auth()->user()->isGuard())
                                    Gate desk
                                @elseif (auth()->user()->isEstateAdmin())
                                    Estate admin
                                @else
                                    Dashboard
                                @endif
                            </a>
                        <a href="{{ route('app.passes.index') }}" @class(['is-active' => request()->routeIs('app.passes.*') && ! request()->routeIs('app.gate.*')])>
                            {{ auth()->user()->isGuard() ? 'Visitor queue' : 'Visitor passes' }}
                        </a>
                        @if (auth()->user()->isGuard())
                            <a href="{{ route('app.gate.lookup') }}" @class(['is-active' => request()->routeIs('app.gate.*')])>Pass lookup</a>
                        @endif
                            @if (auth()->user()->isEstateAdmin() && auth()->user()->needsEstateOnboarding())
                                <a href="{{ route('app.onboarding.show') }}" @class(['is-active' => request()->routeIs('app.onboarding.*')])>Setup</a>
                            @endif
                            @if (auth()->user()->isEstateAdmin())
                                <a href="{{ route('app.users.index') }}" @class(['is-active' => request()->routeIs('app.users.*')])>Users</a>
                                <a href="{{ route('app.billing.show') }}" @class(['is-active' => request()->routeIs('app.billing.*')])>Billing</a>
                                @if (auth()->user()->estate?->hasAddon('elections'))
                                    <a href="{{ route('app.elections.index') }}" @class(['is-active' => request()->routeIs('app.elections.*')])>EXCO elections</a>
                                    <a href="{{ route('app.nominations.index') }}" @class(['is-active' => request()->routeIs('app.nominations.*')])>Nominations</a>
                                @endif
                                @if (auth()->user()->estate?->hasAddon('bulk_sms'))
                                    <a href="{{ route('app.sms-campaigns.index') }}" @class(['is-active' => request()->routeIs('app.sms-campaigns.*')])>Bulk SMS</a>
                                @endif
                                @if (auth()->user()->estate?->hasAddon('security_fees'))
                                    <a href="{{ route('app.security-fees.index') }}" @class(['is-active' => request()->routeIs('app.security-fees.*')])>Security fees</a>
                                @endif
                                <a href="{{ route('app.reports.index') }}" @class(['is-active' => request()->routeIs('app.reports.*')])>Reports</a>
                            @endif
                            @if (auth()->user()->isEstateAdmin() && auth()->user()->estate_id)
                                <a href="{{ route('app.estates.show', auth()->user()->estate_id) }}" @class(['is-active' => request()->routeIs('app.estates.*')])>My estate</a>
                            @endif
                            @if (auth()->user()->canViewAuditTrail())
                                <a href="{{ route('app.audit.index') }}" @class(['is-active' => request()->routeIs('app.audit.*')])>Audit trail</a>
                            @endif
                            @if (auth()->user()->isResident() || auth()->user()->isEstateAdmin())
                                <a href="{{ route('resident.passes.index') }}" @class(['is-active' => request()->routeIs('resident.passes.*')])>WhatsApp share</a>
                            @endif
                            @if (auth()->user()->isResident() && auth()->user()->estate?->hasAddon('elections'))
                                <a href="{{ route('resident.elections.index') }}" @class(['is-active' => request()->routeIs('resident.elections.*')])>EXCO elections</a>
                            @endif
                            @if (auth()->user()->isLiableForLevies() && auth()->user()->estate?->hasAddon('security_fees'))
                                <a href="{{ route('resident.security-fees.index') }}" @class(['is-active' => request()->routeIs('resident.security-fees.*')])>
                                    {{ auth()->user()->isEstateAdmin() ? 'My levies' : 'Security fees' }}
                                </a>
                            @endif
                        @endif
                        <a href="{{ route('app.profile.edit') }}" @class(['is-active' => request()->routeIs('app.profile.*')])>Profile</a>
                    </nav>
                    <form method="POST" action="{{ route('logout') }}" class="admin-logout">
                        @csrf
                        <button type="submit" class="btn-secondary w-full admin-logout__btn" aria-label="Log out">
                            <svg class="admin-logout__icon" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                            </svg>
                            <span class="admin-logout__label">Log out</span>
                        </button>
                    </form>
                </div>
            </aside>

            <div class="admin-main">
                <header class="admin-topbar">
                    <div>
                        <p class="text-sm text-slate-400">{{ str(auth()->user()->role)->headline() }}</p>
                        <h1 class="admin-topbar__title">@yield('heading', 'Dashboard')</h1>
                    </div>
                    <div class="admin-topbar__meta">
                        <span>{{ auth()->user()->name }}</span>
                        @if (auth()->user()->estate)
                            <span class="text-slate-400">{{ auth()->user()->estate->name }}</span>
                        @endif
                    </div>
                </header>

                @if (session('notice'))
                    <div class="admin-notice" role="status">
                        @if (session('notice_title'))
                            <p class="admin-notice__title">{{ session('notice_title') }}</p>
                        @endif
                        <p class="admin-notice__body">{{ session('notice') }}</p>
                    </div>
                @endif

                @if (session('status'))
                    <div class="form-status mb-4">{{ session('status') }}</div>
                @endif

                @if (session('error'))
                    <div class="mb-4 rounded-2xl border border-rose-400/30 bg-rose-500/10 px-4 py-3 text-sm text-rose-100">
                        {{ session('error') }}
                    </div>
                @endif

                @yield('content')
                <p class="admin-legal">
                    &copy; {{ date('Y') }} {{ config('app.legal_name') }}
                    · <a href="{{ route('terms') }}">Terms</a>
                    · <a href="{{ route('privacy') }}">Privacy</a>
                </p>
            </div>
        </div>
    </body>
</html>
