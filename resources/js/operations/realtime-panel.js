const escapeHtml = (value) => String(value ?? '')
    .replaceAll('&', '&amp;')
    .replaceAll('<', '&lt;')
    .replaceAll('>', '&gt;')
    .replaceAll('"', '&quot;')
    .replaceAll("'", '&#039;');

const card = (title, value, detail = '') => `
    <div class="rounded-[var(--nc-radius-md)] border border-slate-200 bg-white p-4 shadow-sm">
        <p class="text-xs font-semibold uppercase text-slate-500">${escapeHtml(title)}</p>
        <p class="mt-2 text-2xl font-bold text-slate-950">${escapeHtml(value)}</p>
        <p class="mt-1 text-xs text-slate-500">${escapeHtml(detail)}</p>
    </div>
`;

const flowCard = (item) => `
    <div class="rounded-[var(--nc-radius-md)] border border-slate-200 bg-white p-4">
        <div class="flex items-center justify-between gap-3">
            <p class="text-sm font-semibold text-slate-700">${escapeHtml(item.label)}</p>
            <span class="text-xl font-bold text-slate-950">${escapeHtml(item.count)}</span>
        </div>
        <p class="mt-2 text-xs text-slate-500">${escapeHtml(item.description)}</p>
    </div>
`;

const listItem = (title, detail = '') => `
    <div class="mb-2 rounded-[var(--nc-radius-sm)] border border-slate-200 bg-white p-3 text-sm">
        <strong>${escapeHtml(title)}</strong>
        <span class="text-slate-500"> ${escapeHtml(detail)}</span>
    </div>
`;

const alertItem = (alert) => `
    <div class="rounded-[var(--nc-radius-sm)] border border-slate-200 bg-white px-3 py-2">
        <div class="flex items-start justify-between gap-3">
            <div>
                <p class="text-sm font-semibold text-slate-950">${escapeHtml(alert.title)}</p>
                <p class="mt-1 text-xs text-slate-500">${escapeHtml(alert.description)}</p>
            </div>
            <span class="text-xs font-semibold uppercase text-slate-500">${escapeHtml(alert.severity)}</span>
        </div>
    </div>
`;

const setIndicator = (root, state, payload = null) => {
    const dot = root.querySelector('[data-live-dot]');
    const label = root.querySelector('[data-last-updated]');
    if (!dot || !label) return;

    dot.className = `size-2 rounded-full ${state === 'offline' ? 'bg-red-500' : state === 'loading' ? 'bg-amber-500' : 'bg-emerald-500'}`;
    if (payload?.last_updated_at) {
        label.textContent = new Date(payload.last_updated_at).toLocaleTimeString('pt-BR');
    } else if (state === 'offline') {
        label.textContent = 'offline';
    }
};

const render = (root, payload) => {
    const kpis = root.querySelector('[data-kpi-grid]');
    if (kpis) {
        kpis.innerHTML = (payload.kpis || []).map((item) => card(item.label, item.value, item.detail)).join('');
    }

    const flow = root.querySelector('[data-flow-list]');
    if (flow) {
        flow.innerHTML = (payload.flow || []).map(flowCard).join('');
    }

    const alerts = root.querySelector('[data-alert-list]');
    if (alerts) {
        alerts.innerHTML = (payload.alerts || []).length
            ? payload.alerts.map(alertItem).join('')
            : '<p class="rounded-[var(--nc-radius-sm)] border border-emerald-200 bg-emerald-50 px-3 py-2 text-sm text-emerald-800">Nenhum alerta ativo.</p>';
    }

    const hd = root.querySelector('[data-hd-sessions]');
    if (hd) {
        hd.innerHTML = (payload.hd_sessions || []).map((session) => listItem(session.patient, `· ${session.status} · ${session.station || 'sem posição'}`)).join('');
    }

    const appointments = root.querySelector('[data-appointments]');
    if (appointments) {
        appointments.innerHTML = (payload.appointments || []).map((appointment) => listItem(appointment.scheduled_at, `${appointment.patient} · ${appointment.status}`)).join('');
    }

    const professionals = root.querySelector('[data-professionals]');
    if (professionals) {
        professionals.innerHTML = (payload.professionals_on_duty || []).length
            ? payload.professionals_on_duty.map((professional) => listItem(professional.name, `· ${professional.role} · ${professional.starts_at}-${professional.ends_at}`)).join('')
            : '<p class="text-sm text-slate-500">Sem plantões vigentes.</p>';
    }

    setIndicator(document, 'ok', payload);
};

export function setupOperationalRealtimePanel() {
    const root = document.querySelector('[data-operations-panel]');
    if (!root) return;

    let busy = false;
    const interval = Math.max(Number(root.dataset.refreshSeconds || 30), 10) * 1000;

    const refresh = async () => {
        if (busy) return;
        busy = true;
        setIndicator(document, 'loading');

        try {
            const response = await fetch(root.dataset.url, { headers: { Accept: 'application/json' } });
            if (!response.ok) throw new Error(`HTTP ${response.status}`);
            render(root, await response.json());
        } catch {
            setIndicator(document, 'offline');
        } finally {
            busy = false;
        }
    };

    document.querySelectorAll('[data-refresh-now]').forEach((button) => {
        button.addEventListener('click', (event) => {
            event.preventDefault();
            refresh();
        });
    });
    window.addEventListener('online', refresh);
    window.addEventListener('offline', () => setIndicator(document, 'offline'));
    setInterval(refresh, interval);
}
