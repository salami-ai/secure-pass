<footer class="marketing-footer">
    <div class="marketing-footer__inner">
        <div>
            <p class="marketing-brand__name">Secure Pass</p>
            <p class="marketing-footer__copy">Tenant access control for gated residential estates.</p>
            <p class="marketing-footer__legal">
                &copy; {{ date('Y') }} {{ config('app.legal_name') }}. All rights reserved.
            </p>
        </div>
        <div class="marketing-footer__links">
            <a href="{{ route('features') }}">Features</a>
            <a href="{{ route('pricing') }}">Pricing</a>
            <a href="{{ route('contact') }}">Contact</a>
            <a href="{{ route('terms') }}">Terms</a>
            <a href="{{ route('privacy') }}">Privacy</a>
            <a href="{{ route('login') }}">Log in</a>
            <a href="{{ route('demo') }}">Ops demo</a>
        </div>
    </div>
</footer>
