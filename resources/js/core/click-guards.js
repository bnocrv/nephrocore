const interactiveSelectors = [
    '[data-dropdown-trigger]',
    '[data-sidebar-open]',
    '[data-sidebar-close]',
    '[data-refresh-button]',
    '[data-refresh-now]',
    '[data-modal-close]',
    '[data-toast-close]',
    '[data-quick-view-url]',
].join(',');

export function setupClickGuards() {
    document.addEventListener('click', (event) => {
        const anchor = event.target.closest?.('a[href="#"]');
        if (anchor) {
            event.preventDefault();
            return;
        }

        const control = event.target.closest?.(interactiveSelectors);
        if (control) {
            event.preventDefault();
        }
    }, { capture: true });
}
