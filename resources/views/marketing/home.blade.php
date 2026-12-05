@extends('layouts.marketing')

@section('title', 'Secure Pass — Gate access for residential estates')
@section('meta_description', 'Secure Pass helps gated estates approve visitors, track walk-in and vehicle entry, and verify access with WhatsApp-first OTP workflows.')

@section('content')
    <section class="hero">
        <div class="hero__bg-effects" aria-hidden="true">
            <div class="hero__orb hero__orb--1"></div>
            <div class="hero__orb hero__orb--2"></div>
            <div class="hero__orb hero__orb--3"></div>
            <div class="hero__grid"></div>
        </div>

        <div class="hero__copy reveal">
            <div class="hero__badge">
                <span class="hero__badge-dot"></span>
                Trusted by residential estates
            </div>
            <h1 class="hero__title">Estate gates,<br><span class="hero__title-accent">under control.</span></h1>
            <p class="hero__support">
                Approve visitors, clear cars at the gate, and verify entry with WhatsApp-first passes built for residential estates.
            </p>
            <div class="hero__actions">
                <a href="{{ route('contact') }}" class="btn-primary btn-lg btn-glow">
                    <span>Request estate access</span>
                    <svg class="btn-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3"/></svg>
                </a>
                <a href="{{ route('pricing') }}" class="btn-secondary btn-lg">View pricing</a>
            </div>
            <div class="hero__trust">
                <div class="hero__trust-avatars">
                    <span class="hero__trust-avatar" style="--hue: 160">EM</span>
                    <span class="hero__trust-avatar" style="--hue: 220">PH</span>
                    <span class="hero__trust-avatar" style="--hue: 280">LG</span>
                    <span class="hero__trust-avatar" style="--hue: 340">AB</span>
                </div>
                <p class="hero__trust-text">Join <strong>50+</strong> estates already using Secure Pass</p>
            </div>
        </div>

        <div class="hero__visual reveal" aria-hidden="true">
            <div class="hero-scene">
                <div class="hero-scene__sky"></div>
                <div class="hero-scene__road"></div>
                <div class="hero-scene__gate hero-scene__gate--left"></div>
                <div class="hero-scene__gate hero-scene__gate--right"></div>
                <div class="hero-scene__booth"></div>
                <div class="hero-scene__pass">
                    <span class="hero-scene__pass-label">Pass ID</span>
                    <span class="hero-scene__pass-code">SP-4821</span>
                    <strong class="hero-scene__pass-status">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                        Cleared
                    </strong>
                </div>
                <div class="hero-scene__car"></div>
            </div>
            <div class="hero-scene__float hero-scene__float--1">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
            </div>
            <div class="hero-scene__float hero-scene__float--2">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>
            </div>
        </div>
    </section>

    <section class="marketing-section stats-section">
        <div class="stats-grid reveal">
            <div class="stat-card">
                <span class="stat-value" data-count="50">50+</span>
                <span class="stat-label">Estates Protected</span>
            </div>
            <div class="stat-card">
                <span class="stat-value" data-count="10000">10K+</span>
                <span class="stat-label">Passes Verified</span>
            </div>
            <div class="stat-card">
                <span class="stat-value">99.9%</span>
                <span class="stat-label">Uptime</span>
            </div>
            <div class="stat-card">
                <span class="stat-value">&lt;3s</span>
                <span class="stat-label">Verification Time</span>
            </div>
        </div>
    </section>

    <section class="marketing-section">
        <div class="section-intro reveal">
            <p class="section-kicker">How it works</p>
            <h2 class="section-title">From resident invite to gate clearance.</h2>
            <p class="section-support">One clean flow for walk-in guests and vehicle visitors across every subscribed estate.</p>
        </div>
        <ol class="steps">
            <li class="steps__item reveal">
                <div class="steps__icon">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                </div>
                <span class="steps__num">01</span>
                <h3>Resident creates a pass</h3>
                <p>Capture visitor details, visit purpose, and arrival window from a mobile-first screen.</p>
            </li>
            <li class="steps__item reveal">
                <div class="steps__icon">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8.684 13.342C8.886 12.938 9 12.482 9 12c0-.482-.114-.938-.316-1.342m0 2.684a3 3 0 110-2.684m0 2.684l6.632 3.316m-6.632-6l6.632-3.316m0 0a3 3 0 105.367-2.684 3 3 0 00-5.367 2.684zm0 9.316a3 3 0 105.368 2.684 3 3 0 00-5.368-2.684z"/></svg>
                </div>
                <span class="steps__num">02</span>
                <h3>Share by WhatsApp</h3>
                <p>Send from WhatsApp Business or let residents share from their own phone at near-zero cost.</p>
            </li>
            <li class="steps__item reveal">
                <div class="steps__icon">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
                <span class="steps__num">03</span>
                <h3>Guard verifies at the gate</h3>
                <p>Confirm the OTP, log walk-in or vehicle entry, and keep a full access trail.</p>
            </li>
        </ol>
    </section>

    <section class="marketing-section marketing-section--features">
        <div class="section-intro reveal">
            <p class="section-kicker">Built for estates</p>
            <h2 class="section-title">Multi-tenant by design.</h2>
            <p class="section-support">Each estate gets its own workspace, subscription, and delivery preferences on one Secure Pass platform.</p>
        </div>
        <div class="feature-strip">
            <article class="feature-strip__item reveal">
                <div class="feature-strip__icon">
                    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                </div>
                <h3>Walk-in tracking</h3>
                <p>Pedestrian visitors get timed passes with host details and purpose of visit.</p>
            </article>
            <article class="feature-strip__item reveal">
                <div class="feature-strip__icon">
                    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M9 17a2 2 0 11-4 0 2 2 0 014 0zM19 17a2 2 0 11-4 0 2 2 0 014 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1M5 17a2 2 0 104 0m-4 0a2 2 0 114 0m6 0a2 2 0 104 0m-4 0a2 2 0 114 0"/></svg>
                </div>
                <h3>Vehicle clearance</h3>
                <p>Capture make, color, and plate number before the car reaches the barrier.</p>
            </article>
            <article class="feature-strip__item reveal">
                <div class="feature-strip__icon">
                    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                </div>
                <h3>OTP flexibility</h3>
                <p>WhatsApp-first delivery with optional paid SMS when an estate enables the add-on.</p>
            </article>
        </div>
    </section>

    <section class="marketing-section">
        <div class="cta-band reveal">
            <div class="cta-band__content">
                <p class="section-kicker">Ready when your estate is</p>
                <h2 class="section-title">Start with WhatsApp.<br>Add SMS only if you need it.</h2>
                <p class="cta-band__desc">Get your estate set up in minutes. No complex hardware. No long contracts.</p>
            </div>
            <div class="cta-band__actions">
                <a href="{{ route('pricing') }}" class="btn-primary btn-lg btn-glow">
                    See plans
                    <svg class="btn-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3"/></svg>
                </a>
                <a href="{{ route('demo') }}" class="btn-secondary btn-lg">Explore live demo</a>
            </div>
        </div>
    </section>
@endsection
