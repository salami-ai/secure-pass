<button
    type="button"
    class="{{ ($variant ?? 'fixed') === 'nav' ? 'theme-toggle theme-toggle--nav' : 'theme-toggle' }}"
    data-theme-toggle
    aria-pressed="false"
    aria-label="Switch to light theme"
>
    <svg data-theme-icon-sun class="theme-toggle__icon" viewBox="0 0 24 24" fill="none" aria-hidden="true">
        <circle cx="12" cy="12" r="4" stroke="currentColor" stroke-width="1.8"/>
        <path d="M12 2.5v2.2M12 19.3v2.2M4.7 4.7l1.6 1.6M17.7 17.7l1.6 1.6M2.5 12h2.2M19.3 12h2.2M4.7 19.3l1.6-1.6M17.7 6.3l1.6-1.6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
    </svg>
    <svg data-theme-icon-moon class="theme-toggle__icon" viewBox="0 0 24 24" fill="none" aria-hidden="true">
        <path d="M19.5 13.2A7.5 7.5 0 0 1 10.8 4.5 7.6 7.6 0 1 0 19.5 13.2Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
    </svg>
    <span data-theme-label-dark>Light</span>
    <span data-theme-label-light>Dark</span>
</button>
