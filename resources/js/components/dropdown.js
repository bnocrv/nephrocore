export function setupDropdowns() {
    document.querySelectorAll('[data-dropdown]').forEach((root) => {
        const trigger = root.querySelector('[data-dropdown-trigger]');
        const panel = root.querySelector('[data-dropdown-panel]');

        if (!trigger || !panel) {
            return;
        }

        trigger.addEventListener('click', (event) => {
            event.preventDefault();
            const expanded = trigger.getAttribute('aria-expanded') === 'true';
            trigger.setAttribute('aria-expanded', String(!expanded));
            panel.toggleAttribute('hidden', expanded);
        });

        document.addEventListener('click', (event) => {
            if (!root.contains(event.target)) {
                trigger.setAttribute('aria-expanded', 'false');
                panel.setAttribute('hidden', '');
            }
        });
    });
}
