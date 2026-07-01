import { saveScrollPosition } from './scroll-restoration';

export function setupAutoRefresh() {
    document.querySelectorAll('[data-auto-refresh-seconds]').forEach((node) => {
        const seconds = Math.max(Number(node.dataset.autoRefreshSeconds || 30), 10);

        window.setTimeout(() => {
            saveScrollPosition();
            window.location.reload();
        }, seconds * 1000);
    });
}
