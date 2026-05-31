export function setupToasts() {
    document.querySelectorAll('.nc-toast').forEach((toast) => {
        const close = () => {
            toast.classList.add('opacity-0', 'translate-x-4');
            window.setTimeout(() => toast.remove(), 180);
        };

        toast.querySelector('[data-toast-close]')?.addEventListener('click', close);
        window.setTimeout(close, 5200);
    });
}
