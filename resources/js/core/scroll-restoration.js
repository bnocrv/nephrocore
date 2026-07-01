const keyFor = (url = window.location.href) => {
    const parsed = new URL(url, window.location.origin);

    return `nc-scroll:${parsed.pathname}${parsed.search}`;
};

export function saveScrollPosition(url = window.location.href) {
    try {
        sessionStorage.setItem(keyFor(url), String(window.scrollY || 0));
    } catch {
        // Storage can be blocked in restricted browser contexts.
    }
}

export function setupScrollRestoration() {
    if ('scrollRestoration' in history) {
        history.scrollRestoration = 'manual';
    }

    requestAnimationFrame(() => {
        try {
            const key = keyFor();
            const value = sessionStorage.getItem(key);

            if (value === null) {
                return;
            }

            sessionStorage.removeItem(key);
            window.scrollTo({ top: Number(value) || 0, behavior: 'auto' });
        } catch {
            // Ignore storage/URL edge cases.
        }
    });

    document.addEventListener('submit', (event) => {
        const form = event.target;

        if (!(form instanceof HTMLFormElement)) {
            return;
        }

        const action = form.getAttribute('action') || window.location.href;
        const url = new URL(action, window.location.href);

        saveScrollPosition();
        saveScrollPosition(url.href);
    }, { capture: true });

    document.addEventListener('click', (event) => {
        const control = event.target.closest?.('[data-preserve-scroll], button, [role="button"]');

        if (control) {
            saveScrollPosition();
        }

        const link = event.target.closest?.('a[href]');

        if (!link) {
            return;
        }

        const url = new URL(link.getAttribute('href'), window.location.href);

        if (url.origin === window.location.origin && url.pathname === window.location.pathname) {
            saveScrollPosition(url.href);
        }
    }, { capture: true });
}
