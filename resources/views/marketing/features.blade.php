@extends('layouts.marketing')

@section('title', 'Features — Secure Pass')
@section('meta_description', 'Explore Secure Pass features for visitor passes, vehicle clearance, OTP delivery, and multi-estate access control.')

@section('content')
    <section class="page-hero page-hero--features">
        <div class="page-hero__bg" aria-hidden="true">
            <div class="page-hero__orb page-hero__orb--1"></div>
            <div class="page-hero__orb page-hero__orb--2"></div>
        </div>
        <div class="page-hero__inner reveal">
            <div class="page-hero__badge">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                Powerful Features
            </div>
            <h1 class="page-hero__title">Everything your gate team needs <span class="text-gradient">on one mobile flow.</span></h1>
            <p class="page-hero__support">
                Designed for residents, guards, and estate managers who need fast decisions at the entrance.
            </p>
        </div>
    </section>

    <section class="marketing-section">
        <div class="section-intro reveal">
            <p class="section-kicker">Core Features</p>
            <h2 class="section-title">Access control made simple.</h2>
            <p class="section-support">Everything you need to manage visitor access and estate security.</p>
        </div>
        <div class="feature-grid">
            <article class="feature-card reveal">
                <div class="feature-card__icon">
                    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z"/></svg>
                </div>
                <h2>Visitor pass management</h2>
                <p>Create, schedule, and expire guest passes with host unit details and visit purpose.</p>
            </article>
            <article class="feature-card reveal">
                <div class="feature-card__icon">
                    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M9 17a2 2 0 11-4 0 2 2 0 014 0zM19 17a2 2 0 11-4 0 2 2 0 014 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1M5 17a2 2 0 104 0m-4 0a2 2 0 114 0m6 0a2 2 0 104 0m-4 0a2 2 0 114 0"/></svg>
                </div>
                <h2>Walk-in and vehicle modes</h2>
                <p>Track pedestrians separately from cars, including plate, color, and vehicle make.</p>
            </article>
            <article class="feature-card reveal">
                <div class="feature-card__icon feature-card__icon--whatsapp">
                    <svg width="28" height="28" viewBox="0 0 24 24" fill="currentColor"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                </div>
                <h2>WhatsApp-first OTP</h2>
                <p>Default to low-cost WhatsApp delivery, with resident share links or Business API options.</p>
            </article>
        </div>
    </section>

    <section class="marketing-section marketing-section--alt">
        <div class="section-intro reveal">
            <p class="section-kicker">Add-on Modules</p>
            <h2 class="section-title">Scale with paid features.</h2>
            <p class="section-support">Enable additional capabilities as your estate operations grow.</p>
        </div>
        <div class="feature-grid">
            <article class="feature-card reveal">
                <div class="feature-card__icon">
                    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/></svg>
                </div>
                <div class="feature-card__badge">Add-on</div>
                <h2>Optional SMS add-on</h2>
                <p>Enable SMS only for estates that need it, then bill usage as a paid service.</p>
            </article>
            <article class="feature-card reveal">
                <div class="feature-card__icon">
                    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z"/></svg>
                </div>
                <div class="feature-card__badge">Add-on</div>
                <h2>Bulk SMS broadcasts</h2>
                <p>Send estate notices to residents as a paid add-on, using the same SMS gateway as OTP delivery.</p>
            </article>
            <article class="feature-card reveal">
                <div class="feature-card__icon">
                    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
                <div class="feature-card__badge">Add-on</div>
                <h2>EXCO election portal</h2>
                <p>Run resident executive elections with positions, candidates, and one ballot per resident.</p>
            </article>
            <article class="feature-card reveal">
                <div class="feature-card__icon">
                    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                </div>
                <div class="feature-card__badge">Add-on</div>
                <h2>Security fee management</h2>
                <p>Issue monthly levies, record cash or transfer payments, and collect online through Paystack when enabled.</p>
            </article>
        </div>
    </section>

    <section class="marketing-section">
        <div class="section-intro reveal">
            <p class="section-kicker">Platform</p>
            <h2 class="section-title">Built for scale.</h2>
            <p class="section-support">Enterprise-grade infrastructure for multi-estate operations.</p>
        </div>
        <div class="feature-grid feature-grid--2col">
            <article class="feature-card feature-card--horizontal reveal">
                <div class="feature-card__icon">
                    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/></svg>
                </div>
                <div class="feature-card__content">
                    <h2>Gate audit trail</h2>
                    <p>Log check-ins, pre-clearance, OTP events, and WhatsApp share actions for accountability. Full history of every access event at your estate gates.</p>
                </div>
            </article>
            <article class="feature-card feature-card--horizontal reveal">
                <div class="feature-card__icon">
                    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                </div>
                <div class="feature-card__content">
                    <h2>Multi-tenant subscriptions</h2>
                    <p>Run many estates on one Secure Pass service with isolated data and plan controls. Each estate has its own workspace, billing, and preferences.</p>
                </div>
            </article>
        </div>
    </section>

    <section class="marketing-section">
        <div class="cta-band reveal">
            <div class="cta-band__content">
                <p class="section-kicker">See it in action</p>
                <h2 class="section-title">Try the resident WhatsApp share flow today.</h2>
                <p class="cta-band__desc">Experience how easy it is to create and share visitor passes.</p>
            </div>
            <div class="cta-band__actions">
                <a href="{{ route('demo') }}" class="btn-primary btn-lg btn-glow">
                    Open live demo
                    <svg class="btn-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3"/></svg>
                </a>
                <a href="{{ route('pricing') }}" class="btn-secondary btn-lg">Compare plans</a>
            </div>
        </div>
    </section>
@endsection
