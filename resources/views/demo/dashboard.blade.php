<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ config('app.name', 'Secure Pass') }}</title>
        <meta
            name="description"
            content="Secure Pass is a mobile-first Laravel app for gated estates, visitor access control, multi-tenant subscriptions, and OTP-verified entry workflows."
        >
        @include('partials.theme-boot')
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body>
        @include('partials.theme-toggle')
        <div class="app-shell mx-auto flex min-h-screen max-w-7xl flex-col px-4 py-6 sm:px-6 lg:px-8">
            <div class="mb-4 flex items-center justify-between gap-3 text-sm text-slate-400">
                <a href="{{ route('home') }}" class="hover:text-white">← Marketing site</a>
                <a href="{{ route('pricing') }}" class="hover:text-white">Pricing</a>
            </div>
            <header class="mb-8">
                <div class="glass-card flex flex-col gap-4 p-4 sm:flex-row sm:items-center sm:justify-between sm:p-6">
                    <div>
                        <p class="text-sm font-semibold uppercase tracking-[0.3em] text-brand-100/80">Secure Pass</p>
                        <h1 class="mt-2 text-3xl font-semibold text-white sm:text-4xl">Ops demo dashboard</h1>
                        <p class="mt-3 max-w-2xl text-sm leading-6 text-slate-300 sm:text-base">
                            Live sample of multi-estate visitor control, walk-in and vehicle tracking, and OTP delivery health.
                        </p>
                        <div class="mt-5 flex flex-col gap-3 sm:flex-row">
                            <a
                                href="{{ route('resident.passes.index') }}"
                                class="inline-flex items-center justify-center rounded-2xl bg-brand-500 px-5 py-3 text-sm font-semibold text-slate-950 transition hover:bg-brand-100"
                            >
                                Open resident passes
                            </a>
                            <a
                                href="{{ route('resident.passes.index') }}"
                                class="inline-flex items-center justify-center rounded-2xl border border-white/15 bg-white/5 px-5 py-3 text-sm font-semibold text-white transition hover:border-brand-500/40"
                            >
                                Share on WhatsApp
                            </a>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3 text-sm text-slate-200 sm:w-72">
                        <div class="metric-tile">
                            <p class="text-slate-400">Live estates</p>
                            <p class="mt-2 text-2xl font-semibold text-white">{{ $overview['total_estates'] }}</p>
                        </div>
                        <div class="metric-tile">
                            <p class="text-slate-400">Active visitors</p>
                            <p class="mt-2 text-2xl font-semibold text-white">{{ $overview['active_visits'] }}</p>
                        </div>
                    </div>
                </div>
            </header>

            <main class="space-y-8">
                <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
                    <article class="metric-tile">
                        <p class="text-sm text-slate-400">Pending arrivals</p>
                        <p class="mt-3 text-3xl font-semibold text-white">{{ $overview['pending_arrivals'] }}</p>
                        <p class="mt-2 text-xs text-slate-400">Approved visitor passes still expected at the gate.</p>
                    </article>
                    <article class="metric-tile">
                        <p class="text-sm text-slate-400">Walk-ins today</p>
                        <p class="mt-3 text-3xl font-semibold text-white">{{ $overview['walk_ins_today'] }}</p>
                        <p class="mt-2 text-xs text-slate-400">Guests entering on foot through pedestrian access points.</p>
                    </article>
                    <article class="metric-tile">
                        <p class="text-sm text-slate-400">Vehicles today</p>
                        <p class="mt-3 text-3xl font-semibold text-white">{{ $overview['vehicles_today'] }}</p>
                        <p class="mt-2 text-xs text-slate-400">Cars and delivery vehicles cleared through registered plate details.</p>
                    </article>
                    <article class="metric-tile">
                        <p class="text-sm text-slate-400">OTP verified</p>
                        <p class="mt-3 text-3xl font-semibold text-white">{{ $otpHealth['verified'] }}</p>
                        <p class="mt-2 text-xs text-slate-400">Visits confirmed with one-time passcodes before entry.</p>
                    </article>
                    <article class="metric-tile">
                        <p class="text-sm text-slate-400">OTP delivery rate</p>
                        <p class="mt-3 text-3xl font-semibold text-white">{{ $otpHealth['delivery_rate'] }}%</p>
                        <p class="mt-2 text-xs text-slate-400">Ready for SMS or WhatsApp gateway integration via env configuration.</p>
                    </article>
                </section>

                <section class="grid gap-6 xl:grid-cols-[1.4fr,1fr]">
                    <article class="glass-card p-5 sm:p-6">
                        <div class="flex items-center justify-between gap-3">
                            <div>
                                <p class="text-sm font-medium text-brand-100">Estate subscriptions</p>
                                <h2 class="mt-1 text-xl font-semibold text-white">Multi-tenant visibility</h2>
                            </div>
                            <span class="status-pill border-brand-400/30 bg-brand-500/10 text-brand-100">Tenant ready</span>
                        </div>
                        <div class="mt-5 space-y-4">
                            @foreach ($estates as $estate)
                                <div class="rounded-2xl border border-white/8 bg-slate-900/60 p-4">
                                    <div class="flex items-start justify-between gap-3">
                                        <div>
                                            <h3 class="text-lg font-semibold text-white">{{ $estate->name }}</h3>
                                            <p class="text-sm text-slate-400">{{ $estate->city }}, {{ $estate->state }} • {{ ucfirst($estate->subscription_plan) }} plan</p>
                                            <p class="mt-1 text-xs text-slate-500">
                                                OTP: {{ str($estate->default_otp_channel)->replace('_', ' ')->headline() }}
                                                @if ($estate->sms_enabled)
                                                    • SMS add-on on
                                                @else
                                                    • SMS add-on off
                                                @endif
                                            </p>
                                        </div>
                                        <span class="status-pill border-white/10 bg-white/5 text-slate-200">{{ ucfirst($estate->subscription_status) }}</span>
                                    </div>
                                    <div class="mt-4 grid grid-cols-2 gap-3 text-sm sm:grid-cols-4">
                                        <div>
                                            <p class="text-slate-500">Visitor passes</p>
                                            <p class="mt-1 font-semibold text-white">{{ $estate->visitor_passes_count }}</p>
                                        </div>
                                        <div>
                                            <p class="text-slate-500">Active</p>
                                            <p class="mt-1 font-semibold text-white">{{ $estate->active_passes_count }}</p>
                                        </div>
                                        <div>
                                            <p class="text-slate-500">Walk-ins</p>
                                            <p class="mt-1 font-semibold text-white">{{ $estate->walk_in_events_count }}</p>
                                        </div>
                                        <div>
                                            <p class="text-slate-500">Vehicles</p>
                                            <p class="mt-1 font-semibold text-white">{{ $estate->vehicle_events_count }}</p>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </article>

                    <article class="glass-card p-5 sm:p-6">
                        <p class="text-sm font-medium text-brand-100">OTP delivery strategy</p>
                        <h2 class="mt-1 text-xl font-semibold text-white">WhatsApp first, SMS optional</h2>
                        <div class="mt-5 space-y-4">
                            <div class="rounded-2xl border border-emerald-400/20 bg-emerald-500/10 p-4">
                                <p class="text-sm font-semibold text-emerald-100">Recommended model</p>
                                <p class="mt-2 text-sm leading-6 text-emerald-50/90">
                                    Default to WhatsApp for lower cost. Let residents share passes from their own WhatsApp when needed.
                                    Keep SMS as a paid estate add-on for guests without WhatsApp.
                                </p>
                            </div>
                            <ol class="space-y-3 text-sm text-slate-300">
                                <li class="rounded-2xl border border-white/8 bg-white/5 p-4">1. Estate sets default channel: WhatsApp Business or resident WhatsApp share.</li>
                                <li class="rounded-2xl border border-white/8 bg-white/5 p-4">2. Resident preference can override to WhatsApp share for personal guest invites.</li>
                                <li class="rounded-2xl border border-white/8 bg-white/5 p-4">3. SMS only runs when the estate has enabled and paid for the SMS add-on.</li>
                                <li class="rounded-2xl border border-white/8 bg-white/5 p-4">4. Provider abstraction lets you plug Meta Cloud API, Termii, Twilio, or any HTTP SMS API later.</li>
                            </ol>
                        </div>
                    </article>
                </section>

                <section class="grid gap-6 lg:grid-cols-2">
                    <article class="glass-card p-5 sm:p-6">
                        <div class="flex items-center justify-between gap-3">
                            <div>
                                <p class="text-sm font-medium text-brand-100">Visitor queue</p>
                                <h2 class="mt-1 text-xl font-semibold text-white">Active and scheduled passes</h2>
                            </div>
                            <span class="status-pill border-indigo-400/30 bg-indigo-500/10 text-indigo-100">Mobile first</span>
                        </div>
                        <div class="mt-5 space-y-4">
                            @foreach ($activePasses as $pass)
                                <div class="rounded-2xl border border-white/8 bg-slate-900/60 p-4">
                                    <div class="flex items-start justify-between gap-3">
                                        <div>
                                            <h3 class="font-semibold text-white">{{ $pass->visitor_name }}</h3>
                                            <p class="text-sm text-slate-400">{{ $pass->estate->name }} • Host: {{ $pass->host->name }}</p>
                                        </div>
                                        <span class="status-pill border-white/10 bg-white/5 text-slate-200">{{ str($pass->status)->headline() }}</span>
                                    </div>
                                    <div class="mt-4 grid gap-2 text-sm text-slate-300 sm:grid-cols-2">
                                        <p><span class="text-slate-500">Purpose:</span> {{ $pass->visit_purpose }}</p>
                                        <p><span class="text-slate-500">Arrival:</span> {{ $pass->scheduled_for->format('D, g:i A') }}</p>
                                        <p><span class="text-slate-500">Entry mode:</span> {{ str($pass->entry_method)->headline() }}</p>
                                        <p><span class="text-slate-500">OTP:</span> {{ $pass->otp_code ?? 'Pending' }}</p>
                                    </div>
                                    @if ($pass->plate_number)
                                        <p class="mt-3 text-sm text-slate-300"><span class="text-slate-500">Vehicle:</span> {{ $pass->vehicle_color }} {{ $pass->vehicle_make }} • {{ $pass->plate_number }}</p>
                                    @endif
                                    @if ($pass->host && $pass->host->email === 'ada@oakviewsecurepass.app')
                                        <div class="mt-4">
                                            <a
                                                href="{{ route('resident.passes.show', $pass) }}"
                                                class="inline-flex rounded-xl border border-[#25D366]/40 bg-[#25D366]/10 px-3 py-2 text-sm font-semibold text-[#25D366]"
                                            >
                                                Share on WhatsApp
                                            </a>
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </article>

                    <article class="glass-card p-5 sm:p-6">
                        <div class="flex items-center justify-between gap-3">
                            <div>
                                <p class="text-sm font-medium text-brand-100">Gate activity</p>
                                <h2 class="mt-1 text-xl font-semibold text-white">Recent access events</h2>
                            </div>
                            <span class="status-pill border-amber-400/30 bg-amber-500/10 text-amber-100">Audit trail</span>
                        </div>
                        <div class="mt-5 space-y-4">
                            @foreach ($recentEvents as $event)
                                <div class="rounded-2xl border border-white/8 bg-white/5 p-4">
                                    <div class="flex items-start justify-between gap-3">
                                        <div>
                                            <h3 class="font-semibold text-white">{{ str($event->event_type)->headline() }}</h3>
                                            <p class="text-sm text-slate-400">{{ $event->estate->name }} • {{ $event->gate_name }}</p>
                                        </div>
                                        <p class="text-xs uppercase tracking-[0.2em] text-slate-500">{{ $event->event_time->format('g:i A') }}</p>
                                    </div>
                                    <div class="mt-3 grid gap-2 text-sm text-slate-300">
                                        <p><span class="text-slate-500">Method:</span> {{ str($event->entry_method)->headline() }}</p>
                                        <p><span class="text-slate-500">Verified by:</span> {{ $event->verified_by }}</p>
                                        @if ($event->visitorPass)
                                            <p><span class="text-slate-500">Visitor:</span> {{ $event->visitorPass->visitor_name }}</p>
                                        @endif
                                        <p><span class="text-slate-500">Notes:</span> {{ $event->notes }}</p>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </article>
                </section>

                <section class="glass-card p-5 sm:p-6">
                    <div class="grid gap-5 lg:grid-cols-3">
                        <div>
                            <p class="text-sm font-medium text-brand-100">Professional feature set</p>
                            <h2 class="mt-1 text-xl font-semibold text-white">Built for residents, guards, and estate managers</h2>
                        </div>
                        <div class="lg:col-span-2 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                            <div class="rounded-2xl border border-white/8 bg-white/5 p-4 text-sm text-slate-300">Resident-approved visitor passes with scheduled arrival windows.</div>
                            <div class="rounded-2xl border border-white/8 bg-white/5 p-4 text-sm text-slate-300">Vehicle-aware access logging with make, color, and plate capture.</div>
                            <div class="rounded-2xl border border-white/8 bg-white/5 p-4 text-sm text-slate-300">Tenant subscriptions so multiple estates can run on the same service.</div>
                            <div class="rounded-2xl border border-white/8 bg-white/5 p-4 text-sm text-slate-300">OTP verification records that can connect to your current messaging workflow.</div>
                            <div class="rounded-2xl border border-white/8 bg-white/5 p-4 text-sm text-slate-300">Auditable gate events for check-ins, pre-clearance, and guest exits.</div>
                            <div class="rounded-2xl border border-white/8 bg-white/5 p-4 text-sm text-slate-300">Responsive, stylish interface tuned for quick use on mobile devices.</div>
                        </div>
                    </div>
                </section>
            </main>
        </div>
    </body>
</html>
