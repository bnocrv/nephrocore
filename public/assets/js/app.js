/*
 * NephroCore - JavaScript principal.
 *
 * Mantém comportamentos globais de interface. Nada sensível deve ficar aqui:
 * validacoes importantes continuam no PHP/backend.
 */
(function () {
    'use strict';

    const $ = (selector, context = document) => context.querySelector(selector);
    const $$ = (selector, context = document) => Array.from(context.querySelectorAll(selector));

    function onlyDigits(value) {
        return String(value || '').replace(/\D+/g, '');
    }

    function maskCpfValue(value) {
        const digits = onlyDigits(value).slice(0, 11);
        return digits
            .replace(/(\d{3})(\d)/, '$1.$2')
            .replace(/(\d{3})(\d)/, '$1.$2')
            .replace(/(\d{3})(\d{1,2})$/, '$1-$2');
    }

    function maskPhoneValue(value) {
        const digits = onlyDigits(value).slice(0, 11);
        if (digits.length <= 10) {
            return digits
                .replace(/(\d{2})(\d)/, '($1) $2')
                .replace(/(\d{4})(\d)/, '$1-$2');
        }
        return digits
            .replace(/(\d{2})(\d)/, '($1) $2')
            .replace(/(\d{5})(\d)/, '$1-$2');
    }

    function maskCepValue(value) {
        return onlyDigits(value).slice(0, 8).replace(/(\d{5})(\d)/, '$1-$2');
    }

    function maskMoneyValue(value) {
        const digits = onlyDigits(value);
        const number = Number(digits || '0') / 100;
        return number.toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function bindMasks() {
        $$('.js-cpf, [data-mask="cpf"]').forEach((input) => {
            input.addEventListener('input', () => { input.value = maskCpfValue(input.value); });
        });
        $$('.js-phone, [data-mask="phone"]').forEach((input) => {
            input.addEventListener('input', () => { input.value = maskPhoneValue(input.value); });
        });
        $$('.js-cep, [data-mask="cep"]').forEach((input) => {
            input.addEventListener('input', () => { input.value = maskCepValue(input.value); });
        });
        $$('.js-money, [data-mask="money"]').forEach((input) => {
            input.addEventListener('input', () => { input.value = maskMoneyValue(input.value); });
        });
    }

    function setSidebar(open) {
        document.body.classList.toggle('sidebar-open', open);
        $$('[data-sidebar-toggle]').forEach((button) => button.setAttribute('aria-expanded', open ? 'true' : 'false'));
        $$('[data-sidebar-close]').forEach((item) => {
            if (item.classList.contains('mobile-overlay')) {
                item.hidden = !open;
            }
        });
    }

    function bindSidebar() {
        $$('[data-sidebar-toggle]').forEach((button) => button.addEventListener('click', () => setSidebar(!document.body.classList.contains('sidebar-open'))));
        $$('[data-sidebar-close]').forEach((button) => button.addEventListener('click', () => setSidebar(false)));
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') setSidebar(false);
        });
    }

    function confirmWithModal(message) {
        const modal = $('[data-confirm-modal]');
        if (!modal) {
            return Promise.resolve(window.confirm(message));
        }
        const text = $('[data-confirm-message]', modal);
        const ok = $('[data-confirm-ok]', modal);
        const cancel = $('[data-confirm-cancel]', modal);
        text.textContent = message;
        modal.hidden = false;
        ok.focus();

        return new Promise((resolve) => {
            const cleanup = (answer) => {
                modal.hidden = true;
                ok.removeEventListener('click', onOk);
                cancel.removeEventListener('click', onCancel);
                modal.removeEventListener('click', onBackdrop);
                resolve(answer);
            };
            const onOk = () => cleanup(true);
            const onCancel = () => cleanup(false);
            const onBackdrop = (event) => {
                if (event.target === modal) cleanup(false);
            };
            ok.addEventListener('click', onOk);
            cancel.addEventListener('click', onCancel);
            modal.addEventListener('click', onBackdrop);
        });
    }

    function bindConfirmationsAndLoading() {
        annotateCriticalActions();

        $$('form').forEach((form) => {
            form.addEventListener('submit', async (event) => {
                if (event.defaultPrevented) return;
                const submitter = event.submitter;
                const confirmMessage = submitter?.dataset.confirm || form.dataset.confirm;
                if (confirmMessage) {
                    event.preventDefault();
                    const confirmed = await confirmWithModal(confirmMessage);
                    if (!confirmed) return;
                    if (submitter && submitter.name) {
                        const hidden = document.createElement('input');
                        hidden.type = 'hidden';
                        hidden.name = submitter.name;
                        hidden.value = submitter.value;
                        form.appendChild(hidden);
                    }
                    setLoading(form, submitter);
                    form.submit();
                    return;
                }
                setLoading(form, submitter);
            });
        });

        $$('[data-confirm]').forEach((element) => {
            if (element.closest('form')) return;
            element.addEventListener('click', async (event) => {
                const message = element.dataset.confirm || 'Deseja continuar?';
                const confirmed = await confirmWithModal(message);
                if (!confirmed) event.preventDefault();
            });
        });
    }

    function annotateCriticalActions() {
        const criticalWords = ['cancelar', 'inativar', 'revogar', 'excluir', 'pagar', 'realizado'];
        $$('button, a').forEach((element) => {
            if (element.dataset.confirm) return;
            const form = element.closest('form');
            if (form && form.getAttribute('onsubmit')) return;
            const text = String(element.textContent || '').trim().toLowerCase();
            if (criticalWords.some((word) => text.includes(word))) {
                element.dataset.confirm = 'Confirma esta ação?';
            }
        });
    }

    function setLoading(form, submitter) {
        const method = String(form.getAttribute('method') || 'get').toLowerCase();
        if (method !== 'post') return;
        const button = submitter || $('button[type="submit"], button:not([type])', form);
        if (!button || button.dataset.loadingApplied === '1') return;
        button.dataset.loadingApplied = '1';
        button.dataset.originalText = button.innerHTML;
        button.disabled = true;
        button.setAttribute('aria-busy', 'true');
        button.innerHTML = '<span class="spinner-border spinner-border-sm me-1" aria-hidden="true"></span> Processando...';
    }

    function refreshNotificationsCount() {
        const badges = $$('[data-notifications-count]');
        if (!badges.length) return;

        fetch('api/notifications-count.php', {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin'
        })
            .then((response) => response.ok ? response.json() : { count: 0 })
            .then((data) => {
                const count = Number(data.count || 0);
                badges.forEach((badge) => {
                    badge.textContent = String(count);
                    badge.style.display = count > 0 ? 'inline-grid' : 'none';
                });
            })
            .catch(() => {
                badges.forEach((badge) => { badge.style.display = 'none'; });
            });
    }

    function improveTables() {
        $$('.table').forEach((table) => table.classList.add('align-middle'));
        $$('.table-responsive').forEach((wrap) => wrap.setAttribute('tabindex', '0'));
    }

    document.addEventListener('DOMContentLoaded', () => {
        bindSidebar();
        bindMasks();
        bindConfirmationsAndLoading();
        improveTables();
        refreshNotificationsCount();
        window.setInterval(refreshNotificationsCount, 30000);
    });
})();
