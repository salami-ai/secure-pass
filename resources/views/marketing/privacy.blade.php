@extends('layouts.marketing')

@section('title', 'Privacy Policy — Secure Pass')
@section('meta_description', 'How Secure Pass collects, uses, and shares personal data for estate access control in Nigeria.')

@section('content')
    <section class="page-hero page-hero--legal">
        <div class="page-hero__bg" aria-hidden="true">
            <div class="page-hero__orb page-hero__orb--1"></div>
        </div>
        <div class="page-hero__inner reveal">
            <div class="page-hero__badge">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                Legal
            </div>
            <h1 class="page-hero__title">Privacy Policy</h1>
            <p class="page-hero__support">Last updated {{ $updatedAt }}. Operator: {{ config('app.legal_name') }}.</p>
        </div>
    </section>

    <section class="marketing-section">
        <article class="legal-doc reveal">
            <p>
                Secure Pass is a gate-access product for gated residential estates. This policy explains what we collect,
                why we collect it, and who can see it. It is written for the Nigeria Data Protection Act 2023 (NDPA).
            </p>

            <h2>Who we are</h2>
            <p>
                {{ config('app.legal_name') }} operates the Secure Pass websites and application.
                Questions: <a href="mailto:{{ config('app.legal_email') }}">{{ config('app.legal_email') }}</a>.
            </p>

            <h2>Whose data we process</h2>
            <ul>
                <li>People who request estate access on this website</li>
                <li>Estate admins, guards, and residents invited into a workspace</li>
                <li>Visitors named on a pass (usually provided by a host)</li>
                <li>Levy payers where the estate enables security fees</li>
            </ul>

            <h2>What we collect</h2>
            <ul>
                <li>Account details: name, email, phone, role, unit, estate</li>
                <li>Visitor passes: guest name, phone (for OTP), purpose, vehicle details, visit times, gate events</li>
                <li>Payments: Paystack references and office/receipt records for subscriptions and levies</li>
                <li>Messages: bulk SMS content, audience, and delivery status via Termii</li>
                <li>Technical: login sessions, theme preference in your browser (<code>secure-pass-theme</code>)</li>
            </ul>
            <p>
                Estate admins and guards do not see visitor phone numbers on pass review screens. Hosts still need the
                number to send an OTP. Shared activity reports sent to residents show visitor <em>counts</em> only,
                not guest or host names.
            </p>

            <h2>Why we use it</h2>
            <ul>
                <li>To review access requests and create estate workspaces</li>
                <li>To issue and verify visitor passes (including WhatsApp or SMS OTP)</li>
                <li>To run billing, levies, elections, and estate notices that an estate has enabled</li>
                <li>To keep an audit trail of gate activity for the estate that owns the data</li>
                <li>To secure the service (login, invitations, abuse prevention)</li>
            </ul>
            <p>
                We rely on: performing a contract with the estate; legitimate interests in running a secure gate product;
                and consent where you tick a box (for example, this website's access-request form).
            </p>

            <h2>Processors and third parties</h2>
            <p>We use specialist providers. They only get what they need to do their job:</p>
            <ul>
                <li><strong>Paystack</strong> — subscription and levy checkout</li>
                <li><strong>Termii</strong> — SMS OTP and bulk estate SMS</li>
                <li><strong>Meta / WhatsApp</strong> — WhatsApp OTP or resident share links, when that channel is used</li>
                <li><strong>Bunny Fonts</strong> — webfonts on public pages (may see your IP when fonts load)</li>
                <li><strong>Hosting / email</strong> — servers and transactional mail for invitations and request receipts</li>
            </ul>
            <p>Estates remain responsible for how they invite residents and what they put in broadcasts and reports.</p>

            <h2>Sharing inside an estate</h2>
            <p>
                Data stays scoped to the estate workspace. Guards see what they need at the gate. Shared report links
                are unauthenticated: anyone with the link can open the snapshot. Do not post those links publicly.
            </p>

            <h2>How long we keep it</h2>
            <p>
                Access requests, passes, payments, and audit events are kept while the estate subscription is active
                and for a reasonable period afterward so estates can resolve disputes and meet their own record-keeping
                needs. You can ask us to delete or correct your account data using the email above. Visitor pass records
                may be retained as part of the estate's gate log.
            </p>

            <h2>Your rights (NDPA)</h2>
            <p>
                You may request access, correction, deletion, or restriction of your personal data, and you may lodge a
                complaint with the Nigeria Data Protection Commission. Estate users should also contact their estate admin
                for workspace-level changes (units, roles, passes).
            </p>

            <h2>Cookies and local storage</h2>
            <p>
                We use a session cookie to keep you logged in. Theme preference is stored in local storage on your device,
                not as an advertising cookie. We do not run third-party ad trackers on this product.
            </p>

            <h2>Children</h2>
            <p>
                Secure Pass is built for estate operations, not for children to create accounts. Visitor names on a pass
                may include minors when a host invites them; those records are treated as estate operational data.
            </p>

            <h2>Changes</h2>
            <p>We will update this page when the product or the law requires it. The date at the top is the latest version.</p>
        </article>
    </section>
@endsection
