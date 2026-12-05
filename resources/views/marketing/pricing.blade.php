@extends('layouts.marketing')

@section('title', 'Pricing — Secure Pass')
@section('meta_description', 'Simple Secure Pass pricing for gated estates, with WhatsApp-first delivery, optional SMS add-on billing, and 10% off annual plans.')

@section('content')
    <section class="page-hero">
        <div class="page-hero__inner reveal">
            <p class="section-kicker">Pricing</p>
            <h1 class="page-hero__title">Plans that grow with your estate.</h1>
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
                        <p class="pricing-card__badge">Most chosen</p>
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
                        @class(['btn-primary' => $plan['featured'], 'btn-secondary' => ! $plan['featured'], 'pricing-card__cta'])
                    >
                        {{ $plan['cta'] }}
                    </a>
                </article>
            @endforeach
        </div>
    </section>

    <section class="marketing-section">
        <div class="section-intro reveal">
            <p class="section-kicker">Add-ons</p>
            <h2 class="section-title">Pay for extras only when they matter.</h2>
        </div>
        <div class="addon-grid">
            @foreach ($addons as $addon)
                <article class="addon-card reveal">
                    <div>
                        <h3>{{ $addon['name'] }}</h3>
                        <p>{{ $addon['detail'] }}</p>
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
                <summary>Is WhatsApp included in every plan?</summary>
                <p>Yes. Resident WhatsApp share is available on all plans. WhatsApp Business OTP can be connected on Growth and Enterprise.</p>
            </details>
            <details class="faq-item reveal">
                <summary>Do we have to buy SMS?</summary>
                <p>No. SMS is an optional estate add-on. Keep it off to avoid SMS spend, then enable it only for guests without WhatsApp.</p>
            </details>
            <details class="faq-item reveal">
                <summary>Are elections, bulk SMS, and security fees included?</summary>
                <p>No. Those are paid add-ons. Your core plan covers gate access. Secure Pass enables each module per estate when you subscribe to it.</p>
            </details>
            <details class="faq-item reveal">
                <summary>Can we pay annually?</summary>
                <p>Yes. Annual billing is {{ $annualDiscount }}% off the monthly rate. Starter is ₦270,000/year and Growth is ₦594,000/year, billed once with Paystack.</p>
            </details>
            <details class="faq-item reveal">
                <summary>Can one operator manage multiple estates?</summary>
                <p>Yes. Enterprise supports multi-estate tenancy with shared billing and separate estate workspaces.</p>
            </details>
            <details class="faq-item reveal">
                <summary>Can we try before committing?</summary>
                <p>Yes. Approved estates get a 7-day trial workspace. Pay with Paystack before the trial ends to keep access active.</p>
            </details>
        </div>
    </section>
@endsection
