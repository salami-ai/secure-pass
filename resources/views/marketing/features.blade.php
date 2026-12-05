@extends('layouts.marketing')

@section('title', 'Features — Secure Pass')
@section('meta_description', 'Explore Secure Pass features for visitor passes, vehicle clearance, OTP delivery, and multi-estate access control.')

@section('content')
    <section class="page-hero">
        <div class="page-hero__inner reveal">
            <p class="section-kicker">Features</p>
            <h1 class="page-hero__title">Everything your gate team needs on one mobile flow.</h1>
            <p class="page-hero__support">
                Designed for residents, guards, and estate managers who need fast decisions at the entrance.
            </p>
        </div>
    </section>

    <section class="marketing-section">
        <div class="feature-grid">
            <article class="feature-card reveal">
                <h2>Visitor pass management</h2>
                <p>Create, schedule, and expire guest passes with host unit details and visit purpose.</p>
            </article>
            <article class="feature-card reveal">
                <h2>Walk-in and vehicle modes</h2>
                <p>Track pedestrians separately from cars, including plate, color, and vehicle make.</p>
            </article>
            <article class="feature-card reveal">
                <h2>WhatsApp-first OTP</h2>
                <p>Default to low-cost WhatsApp delivery, with resident share links or Business API options.</p>
            </article>
            <article class="feature-card reveal">
                <h2>Optional SMS add-on</h2>
                <p>Enable SMS only for estates that need it, then bill usage as a paid service.</p>
            </article>
            <article class="feature-card reveal">
                <h2>Bulk SMS broadcasts</h2>
                <p>Send estate notices to residents as a paid add-on, using the same SMS gateway as OTP delivery.</p>
            </article>
            <article class="feature-card reveal">
                <h2>EXCO election portal</h2>
                <p>Run resident executive elections with positions, candidates, and one ballot per resident.</p>
            </article>
            <article class="feature-card reveal">
                <h2>Security fee management</h2>
                <p>Issue monthly levies, record cash or transfer payments, and collect online through Paystack when enabled.</p>
            </article>
            <article class="feature-card reveal">
                <h2>Gate audit trail</h2>
                <p>Log check-ins, pre-clearance, OTP events, and WhatsApp share actions for accountability.</p>
            </article>
            <article class="feature-card reveal">
                <h2>Tenant subscriptions</h2>
                <p>Run many estates on one Secure Pass service with isolated data and plan controls.</p>
            </article>
        </div>
    </section>

    <section class="marketing-section">
        <div class="cta-band reveal">
            <div>
                <p class="section-kicker">See it in action</p>
                <h2 class="section-title">Try the resident WhatsApp share flow today.</h2>
            </div>
            <div class="hero__actions">
                <a href="{{ route('resident.passes.index') }}" class="btn-primary">Open resident app</a>
                <a href="{{ route('pricing') }}" class="btn-secondary">Compare plans</a>
            </div>
        </div>
    </section>
@endsection
