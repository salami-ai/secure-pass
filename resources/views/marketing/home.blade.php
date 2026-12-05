@extends('layouts.marketing')

@section('title', 'Secure Pass — Gate access for residential estates')
@section('meta_description', 'Secure Pass helps gated estates approve visitors, track walk-in and vehicle entry, and verify access with WhatsApp-first OTP workflows.')

@section('content')
    <section class="hero">
        <div class="hero__copy reveal">
            <p class="hero__brand">Secure Pass</p>
            <h1 class="hero__title">Estate gates, under control.</h1>
            <p class="hero__support">
                Approve visitors, clear cars at the gate, and verify entry with WhatsApp-first passes built for residential estates.
            </p>
            <div class="hero__actions">
                <a href="{{ route('contact') }}" class="btn-primary btn-lg">Request estate access</a>
                <a href="{{ route('pricing') }}" class="btn-secondary btn-lg">View pricing</a>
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
                    <span>SP-4821</span>
                    <strong>Cleared</strong>
                </div>
                <div class="hero-scene__car"></div>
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
                <span class="steps__num">01</span>
                <h3>Resident creates a pass</h3>
                <p>Capture visitor details, visit purpose, and arrival window from a mobile-first screen.</p>
            </li>
            <li class="steps__item reveal">
                <span class="steps__num">02</span>
                <h3>Share by WhatsApp</h3>
                <p>Send from WhatsApp Business or let residents share from their own phone at near-zero cost.</p>
            </li>
            <li class="steps__item reveal">
                <span class="steps__num">03</span>
                <h3>Guard verifies at the gate</h3>
                <p>Confirm the OTP, log walk-in or vehicle entry, and keep a full access trail.</p>
            </li>
        </ol>
    </section>

    <section class="marketing-section marketing-section--split">
        <div class="section-intro reveal">
            <p class="section-kicker">Built for estates</p>
            <h2 class="section-title">Multi-tenant by design.</h2>
            <p class="section-support">Each estate gets its own workspace, subscription, and delivery preferences on one Secure Pass platform.</p>
        </div>
        <div class="feature-strip">
            <article class="feature-strip__item reveal">
                <h3>Walk-in tracking</h3>
                <p>Pedestrian visitors get timed passes with host details and purpose of visit.</p>
            </article>
            <article class="feature-strip__item reveal">
                <h3>Vehicle clearance</h3>
                <p>Capture make, color, and plate number before the car reaches the barrier.</p>
            </article>
            <article class="feature-strip__item reveal">
                <h3>OTP flexibility</h3>
                <p>WhatsApp-first delivery with optional paid SMS when an estate enables the add-on.</p>
            </article>
        </div>
    </section>

    <section class="marketing-section">
        <div class="cta-band reveal">
            <div>
                <p class="section-kicker">Ready when your estate is</p>
                <h2 class="section-title">Start with WhatsApp. Add SMS only if you need it.</h2>
            </div>
            <div class="hero__actions">
                <a href="{{ route('pricing') }}" class="btn-primary">See plans</a>
                <a href="{{ route('demo') }}" class="btn-secondary">Explore live demo</a>
            </div>
        </div>
    </section>
@endsection
