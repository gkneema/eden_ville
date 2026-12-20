export function initEfiosMotion() {
    const prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const progress = document.getElementById('efios-page-progress');

    document.addEventListener('click', (event) => {
        const anchor = event.target.closest('a[href]');
        if (!anchor || anchor.target === '_blank' || anchor.hasAttribute('download')) {
            return;
        }
        const href = anchor.getAttribute('href') || '';
        if (href.startsWith('#') || href.startsWith('mailto:') || href.startsWith('tel:')) {
            return;
        }
        if (progress) {
            progress.classList.add('is-loading');
        }
    });

    document.addEventListener('submit', () => {
        if (progress) {
            progress.classList.add('is-loading');
        }
    });

    const reveals = Array.from(document.querySelectorAll('.efios-reveal'));
    if (reveals.length > 0) {
        if (prefersReduced || typeof IntersectionObserver === 'undefined') {
            reveals.forEach((el) => el.classList.add('is-visible'));
        } else {
            const observer = new IntersectionObserver(
                (entries) => {
                    entries.forEach((entry) => {
                        if (entry.isIntersecting) {
                            entry.target.classList.add('is-visible');
                            observer.unobserve(entry.target);
                        }
                    });
                },
                { threshold: 0, rootMargin: '80px 0px 0px 0px' }
            );
            reveals.forEach((el) => {
                const rect = el.getBoundingClientRect();
                if (rect.top <= window.innerHeight + 80) {
                    el.classList.add('is-visible');
                } else {
                    observer.observe(el);
                }
            });
        }
    }

    const counters = Array.from(document.querySelectorAll('[data-count-to]'));
    counters.forEach((el) => {
        const target = Number.parseInt(el.getAttribute('data-count-to') || '0', 10);
        if (!Number.isFinite(target) || target <= 0 || prefersReduced) {
            return;
        }

        const start = performance.now();
        const duration = 520;

        const tick = (now) => {
            const elapsed = Math.min(1, (now - start) / duration);
            const eased = 1 - Math.pow(1 - elapsed, 3);
            el.textContent = String(Math.round(target * eased));
            if (elapsed < 1) {
                requestAnimationFrame(tick);
            } else {
                el.textContent = String(target);
            }
        };

        requestAnimationFrame(tick);
    });

    const setupDrawer = (toggleId, drawerId) => {
        const toggle = document.getElementById(toggleId);
        const drawer = document.getElementById(drawerId);
        if (!toggle || !drawer) {
            return;
        }

        toggle.addEventListener('click', () => {
            const expanded = toggle.getAttribute('aria-expanded') === 'true';
            toggle.setAttribute('aria-expanded', expanded ? 'false' : 'true');
            drawer.classList.toggle('hidden', expanded);
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !drawer.classList.contains('hidden')) {
                drawer.classList.add('hidden');
                toggle.setAttribute('aria-expanded', 'false');
                toggle.focus();
            }
        });
    };

    setupDrawer('efios-mobile-nav-toggle', 'efios-mobile-nav-drawer');
    setupDrawer('edv-public-nav-toggle', 'edv-public-nav-drawer');

    // Quote item checkbox counter on /shop
    const quoteCheckboxes = Array.from(document.querySelectorAll('[data-quote-checkbox]'));
    const quoteCountEl = document.getElementById('edv-quote-selected-count');
    if (quoteCheckboxes.length > 0 && quoteCountEl) {
        const updateCount = () => {
            const count = quoteCheckboxes.filter((cb) => cb.checked).length;
            quoteCountEl.textContent = String(count);
        };
        quoteCheckboxes.forEach((cb) => cb.addEventListener('change', updateCount));
        updateCount();
    }
}
