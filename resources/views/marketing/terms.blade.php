@extends('layouts.marketing')

@section('title', 'Terms of Service — Secure Pass')
@section('meta_description', 'Terms for using Secure Pass estate access software, billing, and add-ons.')

@section('content')
    <section class="page-hero page-hero--legal">
        <div class="page-hero__bg" aria-hidden="true">
            <div class="page-hero__orb page-hero__orb--1"></div>
        </div>
        <div class="page-hero__inner reveal">
            <div class="page-hero__badge">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                Legal
            </div>
            <h1 class="page-hero__title">Terms of Service</h1>
            <p class="page-hero__support">Last updated {{ $updatedAt }}. Operator: {{ config('app.legal_name') }}.</p>
        </div>
    </section>

    <section class="marketing-section">
        <article class="legal-doc reveal">
            <p>
                These terms govern use of the Secure Pass website, application, and related services.
                By creating an account, requesting access, or using a workspace, you agree to them.
                Our <a href="{{ route('privacy') }}">Privacy Policy</a> explains how personal data is handled.
            </p>

            <h2>The service</h2>
            <p>
                Secure Pass is software for gated estates: visitor passes, gate logs, optional WhatsApp/SMS OTP,
                billing, and paid add-ons (bulk SMS, EXCO elections, security levies). We grant the estate a
                limited, non-exclusive licence to use the product during an active trial or paid subscription.
                We do not sell the source code. The product UI and original code are copyright
                {{ config('app.legal_name') }}. Laravel and other open-source components keep their own licences.
            </p>

            <h2>Accounts and estates</h2>
            <ul>
                <li>Access requests are reviewed. We may accept or decline a workspace.</li>
                <li>The estate admin is responsible for users they invite and for data they enter (including visitor details).</li>
                <li>Keep passwords confidential. Tell us if you think an account is compromised.</li>
                <li>Do not probe, scrape, or overload the service. Do not use it for anything unlawful.</li>
            </ul>

            <h2>Billing</h2>
            <p>
                Plan prices are shown in Nigerian Naira on the pricing page. Add-ons are extra.
                Subscriptions and online levies may be charged through Paystack. Unless we agree otherwise in writing:
            </p>
            <ul>
                <li>Fees are prepaid for the selected interval (month or year).</li>
                <li>Annual billing is discounted as advertised at checkout.</li>
                <li>Unused time is not refunded if you cancel mid-cycle, except where required by law.</li>
                <li>SMS is usage-based in addition to any add-on fee. Failed or filtered messages may still incur provider cost.</li>
                <li>Prices exclude taxes that may apply. We will add statutory charges if we are required to collect them.</li>
            </ul>
            <p>Enterprise features such as SLA are only in force if we have a signed order with those terms.</p>

            <h2>SMS, WhatsApp, and reports</h2>
            <ul>
                <li>OTP SMS is for visit verification. Bulk SMS is for estate notices the admin chooses to send.</li>
                <li>The estate must have a lawful reason to message residents and must respect NCC DND rules and opt-outs.</li>
                <li>Promotional bulk SMS may not reach numbers on DND. Transactional OTP uses a different route where configured.</li>
                <li>Shared report links are secret. Anyone with the URL can open that snapshot. Do not publish them.</li>
            </ul>

            <h2>Acceptable use at the gate</h2>
            <p>
                Secure Pass is an operations tool. It does not replace physical security, identity checks required by the
                estate, or compliance with local by-laws. We are not liable for a guest who is admitted or turned away
                based on estate staff decisions.
            </p>

            <h2>Availability</h2>
            <p>
                We aim for a reliable service but do not warrant uninterrupted access. Maintenance, provider outages
                (Paystack, Termii, WhatsApp, hosting), or force majeure may cause downtime.
            </p>

            <h2>Liability</h2>
            <p>
                To the fullest extent allowed by Nigerian law, {{ config('app.legal_name') }} is not liable for indirect
                or consequential loss, lost profits, or data loss from estate misuse of the product. Our total liability
                for a claim is limited to the subscription fees the estate paid us in the three months before the claim,
                except for liability that cannot be limited by law (such as fraud).
            </p>

            <h2>Termination</h2>
            <p>
                You may stop using the product at any time. We may suspend or close a workspace for non-payment,
                abuse, or legal risk. After termination, we may delete or anonymise workspace data after a retention period.
            </p>

            <h2>Governing law</h2>
            <p>
                These terms are governed by the laws of the Federal Republic of Nigeria. Courts in Nigeria have
                exclusive jurisdiction, unless a mandatory consumer rule says otherwise.
            </p>

            <h2>Contact</h2>
            <p>
                {{ config('app.legal_name') }} —
                <a href="mailto:{{ config('app.legal_email') }}">{{ config('app.legal_email') }}</a>
            </p>
        </article>
    </section>
@endsection
