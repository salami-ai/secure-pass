@extends('layouts.marketing')

@section('title', 'Pricing — Secure Pass')
@section('meta_description', 'Simple Secure Pass pricing for gated estates, with WhatsApp-first delivery, optional SMS add-on billing, and 10% off annual plans.')

@section('content')
    <section class="page-hero page-hero--features">
        <div class="page-hero__bg" aria-hidden="true">
            <div class="page-hero__orb page-hero__orb--1"></div>
            <div class="page-hero__orb page-hero__orb--2"></div>
        </div>
        <div class="page-hero__inner reveal">
            <div class="page-hero__badge">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                Simple Pricing
            </div>
            <h1 class="page-hero__title">Plans that <span class="text-gradient">grow with your estate.</span></h1>
            <p class="page-hero__support">
                WhatsApp sharing is included. SMS stays optional, so estates only pay for automated text delivery when they enable it.
            </p>
        </div>
    </section>

    <section class="marketing-section" data-pricing data-interval="month">
        <div class="pricing-toggle reveal" role="group" aria-label="Billing interval">
            <button type="button" class="pricing-toggle__option" data-pricing-interval="month" aria-pressed="true">
                Monthly
            </button>
            <button type="button" class="pricing-toggle__option" data-pricing-interval="year" aria-pressed="false">
                Annual
                <span class="pricing-toggle__save">Save {{ $annualDiscount }}%</span>
            </button>
        </div>

        <div class="pricing-grid">
            @foreach ($plans as $plan)
                <article @class(['pricing-card', 'pricing-card--featured' => $plan['featured'], 'reveal'])>
                    @if ($plan['featured'])
                        <p class="pricing-card__badge">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>
                            Most chosen
                        </p>
                    @endif
                    <h2 class="pricing-card__name">{{ $plan['name'] }}</h2>
                    <p class="pricing-card__price is-monthly">
                        <span>{{ $plan['monthly_price'] }}</span>
                        @unless ($plan['custom'])
                            <small>/month</small>
                        @endunless
                    </p>
                    <p class="pricing-card__price is-annual">
                        <span>{{ $plan['annual_price'] }}</span>
                        @unless ($plan['custom'])
                            <small>/year</small>
                        @endunless
                    </p>
                    @unless ($plan['custom'])
                        <p class="pricing-card__annual-note is-annual">
                            {{ $annualDiscount }}% off monthly billing · {{ $plan['annual_monthly_equivalent'] }}/mo equivalent
                        </p>
                    @endunless
                    <p class="pricing-card__desc">{{ $plan['description'] }}</p>
                    <ul class="pricing-card__features">
                        @foreach ($plan['features'] as $feature)
                            <li>{{ $feature }}</li>
                        @endforeach
                    </ul>
                    <a
                        href="{{ route('contact', ['plan' => $plan['slug'], 'interval' => 'month']) }}"
                        data-monthly-href="{{ route('contact', ['plan' => $plan['slug'], 'interval' => 'month']) }}"
                        data-annual-href="{{ route('contact', ['plan' => $plan['slug'], 'interval' => 'year']) }}"
                        @class(['btn-primary btn-glow' => $plan['featured'], 'btn-secondary' => ! $plan['featured'], 'pricing-card__cta'])
                    >
                        {{ $plan['cta'] }}
                        @if ($plan['featured'])
                            <svg class="btn-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3"/></svg>
                        @endif
                    </a>
                </article>
            @endforeach
        </div>
    </section>

    <section class="marketing-section marketing-section--alt">
        <div class="section-intro reveal">
            <p class="section-kicker">Add-ons</p>
            <h2 class="section-title">Pay for extras only when they matter.</h2>
            <p class="section-support">Enable additional modules as your estate operations grow.</p>
        </div>
        <div class="addon-grid">
            @foreach ($addons as $addon)
                <article class="addon-card reveal">
                    <div class="addon-card__content">
                        <div class="addon-card__icon">
                            @if (str_contains(strtolower($addon['name']), 'sms') && str_contains(strtolower($addon['name']), 'bulk'))
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z"/></svg>
                            @elseif (str_contains(strtolower($addon['name']), 'sms'))
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/></svg>
                            @elseif (str_contains(strtolower($addon['name']), 'election'))
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            @elseif (str_contains(strtolower($addon['name']), 'security') || str_contains(strtolower($addon['name']), 'fee'))
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                            @else
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/></svg>
                            @endif
                        </div>
                        <div>
                            <h3>{{ $addon['name'] }}</h3>
                            <p>{{ $addon['detail'] }}</p>
                        </div>
                    </div>
                    <p class="addon-card__price">{{ $addon['price'] }}</p>
                </article>
            @endforeach
        </div>
    </section>

    <section class="marketing-section">
        <div class="section-intro reveal">
            <p class="section-kicker">FAQ</p>
            <h2 class="section-title">Common pricing questions</h2>
        </div>
        <div class="faq-list">
            <details class="faq-item reveal" open>
                <summary>
                    <svg class="faq-item__icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                    Is WhatsApp included in every plan?
                </summary>
                <p>Yes. Resident WhatsApp share is available on all plans. WhatsApp Business OTP can be connected on Growth and Enterprise.</p>
            </details>
            <details class="faq-item reveal">
                <summary>
                    <svg class="faq-item__icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                    Do we have to buy SMS?
                </summary>
                <p>No. SMS is an optional estate add-on. Keep it off to avoid SMS spend, then enable it only for guests without WhatsApp.</p>
            </details>
            <details class="faq-item reveal">
                <summary>
                    <svg class="faq-item__icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                    Are elections, bulk SMS, and security fees included?
                </summary>
                <p>No. Those are paid add-ons. Your core plan covers gate access. Secure Pass enables each module per estate when you subscribe to it.</p>
            </details>
            <details class="faq-item reveal">
                <summary>
                    <svg class="faq-item__icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                    Can we pay annually?
                </summary>
                <p>Yes. Annual billing is {{ $annualDiscount }}% off the monthly rate. Starter is ₦270,000/year and Growth is ₦594,000/year, billed once with Paystack.</p>
            </details>
            <details class="faq-item reveal">
                <summary>
                    <svg class="faq-item__icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                    Can one operator manage multiple estates?
                </summary>
                <p>Yes. Enterprise supports multi-estate tenancy with shared billing and separate estate workspaces.</p>
            </details>
            <details class="faq-item reveal">
                <summary>
                    <svg class="faq-item__icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                    Can we try before committing?
                </summary>
                <p>Yes. Approved estates get a 7-day trial workspace. Pay with Paystack before the trial ends to keep access active.</p>
            </details>
        </div>
    </section>

    <section class="marketing-section">
        <div class="cta-band reveal">
            <div class="cta-band__content">
                <p class="section-kicker">Ready to get started?</p>
                <h2 class="section-title">Request access for your estate today.</h2>
                <p class="cta-band__desc">Our team reviews each request and sets up your workspace within 24 hours.</p>
            </div>
            <div class="cta-band__actions">
                <a href="{{ route('contact') }}" class="btn-primary btn-lg btn-glow">
                    Request access
                    <svg class="btn-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3"/></svg>
                </a>
                <a href="{{ route('demo') }}" class="btn-secondary btn-lg">Explore demo</a>
            </div>
        </div>
    </section>
@endsection
