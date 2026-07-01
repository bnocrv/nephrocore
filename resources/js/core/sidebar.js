export function setupSidebar() {
    const shell = document.querySelector('[data-sidebar-shell]');
    const openButtons = document.querySelectorAll('[data-sidebar-open]');
    const closeButtons = document.querySelectorAll('[data-sidebar-close]');

    if (!shell) {
        return;
    }

    const open = (event) => {
        event?.preventDefault();
        shell.setAttribute('data-sidebar-state', 'open');
    };
    const close = (event) => {
        event?.preventDefault();
        shell.setAttribute('data-sidebar-state', 'closed');
    };

    openButtons.forEach((button) => button.addEventListener('click', open));
    closeButtons.forEach((button) => button.addEventListener('click', close));

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            close();
        }
    });
}
