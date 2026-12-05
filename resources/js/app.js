const THEME_KEY = 'secure-pass-theme';

function preferredTheme() {
    const saved = localStorage.getItem(THEME_KEY);

    if (saved === 'light' || saved === 'dark') {
        return saved;
    }

    return window.matchMedia('(prefers-color-scheme: light)').matches ? 'light' : 'dark';
}

function applyTheme(theme) {
    document.documentElement.setAttribute('data-theme', theme);
    localStorage.setItem(THEME_KEY, theme);

    document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
        button.setAttribute('aria-pressed', theme === 'light' ? 'true' : 'false');
        button.setAttribute(
            'aria-label',
            theme === 'light' ? 'Switch to dark theme' : 'Switch to light theme',
        );
    });
}

function toggleTheme() {
    const current = document.documentElement.getAttribute('data-theme') === 'light' ? 'light' : 'dark';
    applyTheme(current === 'light' ? 'dark' : 'light');
}

document.addEventListener('DOMContentLoaded', () => {
    applyTheme(preferredTheme());

    document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
        button.addEventListener('click', toggleTheme);
    });

    initAdminNav();
    initMarketingReveal();
    initPricingToggle();
    initAppModals();
});

function initAdminNav() {
    const shell = document.querySelector('[data-admin-shell]');

    if (! shell) {
        return;
    }

    const toggle = shell.querySelector('[data-admin-nav-toggle]');
    const backdrop = shell.querySelector('[data-admin-nav-backdrop]');
    const label = shell.querySelector('[data-admin-nav-label]');
    const desktopQuery = window.matchMedia('(min-width: 900px)');

    if (! toggle) {
        return;
    }

    const setOpen = (open) => {
        shell.classList.toggle('admin-shell--nav-open', open);
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        toggle.setAttribute('aria-label', open ? 'Close menu' : 'Open menu');

        if (label) {
            label.textContent = open ? 'Close' : 'Menu';
        }

        if (backdrop) {
            backdrop.hidden = ! open;
        }
    };

    const close = () => setOpen(false);

    toggle.addEventListener('click', () => {
        setOpen(! shell.classList.contains('admin-shell--nav-open'));
    });

    backdrop?.addEventListener('click', close);

    shell.querySelectorAll('.admin-nav a').forEach((link) => {
        link.addEventListener('click', () => {
            if (! desktopQuery.matches) {
                close();
            }
        });
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            close();
        }
    });

    const syncDesktop = () => {
        if (desktopQuery.matches) {
            close();
        }
    };

    if (typeof desktopQuery.addEventListener === 'function') {
        desktopQuery.addEventListener('change', syncDesktop);
    } else {
        desktopQuery.addListener(syncDesktop);
    }
}

function initMarketingReveal() {
    const items = document.querySelectorAll('.reveal');

    if (! items.length) {
        return;
    }

    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    if (reduceMotion || typeof IntersectionObserver === 'undefined') {
        items.forEach((item) => item.classList.add('is-inview'));
        return;
    }

    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (! entry.isIntersecting) {
                return;
            }

            entry.target.classList.add('is-inview');
            observer.unobserve(entry.target);
        });
    }, {
        threshold: 0.16,
        rootMargin: '0px 0px -8% 0px',
    });

    items.forEach((item) => observer.observe(item));
}

function initPricingToggle() {
    const root = document.querySelector('[data-pricing]');

    if (! root) {
        return;
    }

    const setInterval = (interval) => {
        root.dataset.interval = interval;

        root.querySelectorAll('[data-pricing-interval]').forEach((button) => {
            button.setAttribute('aria-pressed', button.dataset.pricingInterval === interval ? 'true' : 'false');
        });

        root.querySelectorAll('[data-monthly-href]').forEach((link) => {
            const href = interval === 'year' ? link.dataset.annualHref : link.dataset.monthlyHref;

            if (href) {
                link.setAttribute('href', href);
            }
        });
    };

    root.querySelectorAll('[data-pricing-interval]').forEach((button) => {
        button.addEventListener('click', () => {
            setInterval(button.dataset.pricingInterval === 'year' ? 'year' : 'month');
        });
    });
}

function initAppModals() {
    const openModal = (dialog) => {
        if (! dialog || typeof dialog.showModal !== 'function' || dialog.open) {
            return;
        }

        dialog.showModal();
    };

    const closeModal = (dialog) => {
        if (dialog?.open) {
            dialog.close();
        }
    };

    document.querySelectorAll('[data-modal-open]').forEach((button) => {
        button.addEventListener('click', () => {
            openModal(document.getElementById(button.getAttribute('data-modal-open')));
        });
    });

    document.querySelectorAll('[data-app-modal]').forEach((dialog) => {
        dialog.querySelectorAll('[data-modal-close]').forEach((button) => {
            button.addEventListener('click', () => closeModal(dialog));
        });

        dialog.addEventListener('click', (event) => {
            if (event.target === dialog) {
                closeModal(dialog);
            }
        });

        if (dialog.hasAttribute('data-open')) {
            openModal(dialog);
        }
    });
}