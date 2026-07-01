const statusClasses = {
    available: 'border-emerald-200 bg-emerald-50/30',
    waiting_patient: 'border-blue-200 bg-blue-50/30',
    in_session: 'border-teal-200 bg-teal-50/30',
    attention: 'border-amber-300 bg-amber-50/40',
    critical: 'border-red-300 bg-red-50/50',
    completed: 'border-slate-200 bg-slate-50',
    maintenance: 'border-violet-200 bg-violet-50/35',
    blocked: 'border-zinc-300 bg-zinc-100/60',
    offline: 'border-zinc-300 bg-zinc-50',
};

const escapeHtml = (value) => String(value ?? '')
    .replaceAll('&', '&amp;')
    .replaceAll('<', '&lt;')
    .replaceAll('>', '&gt;')
    .replaceAll('"', '&quot;')
    .replaceAll("'", '&#039;');

function fmtTime(iso) {
    if (!iso) return '-';
    return new Date(iso).toLocaleTimeString('pt-BR', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
}

function paramsFrom(form) {
    const data = new FormData(form);
    const params = new URLSearchParams();
    for (const [key, value] of data.entries()) {
        if (value !== '') params.set(key, value);
    }
    params.set('poll', '1');
    return params;
}

function stationCard(station) {
    const status = station.composite_status.value;
    const session = station.session;
    const alerts = station.active_alerts?.length || 0;
    const critical = station.critical_events?.length || 0;
    const bp = station.latest_snapshot ? `${station.latest_snapshot.systolic_bp ?? '-'}/${station.latest_snapshot.diastolic_bp ?? '-'}` : '-/-';
    const quickBase = document.querySelector('[data-room-dashboard]')?.dataset.quickBase || '/dialysis/room-dashboard/sessions';
    const link = session && station.actions_available?.view_session ? `<div class="flex gap-2"><button type="button" class="inline-flex h-8 items-center rounded-md border border-slate-200 bg-white px-3 text-xs font-bold text-slate-700 hover:bg-slate-50" data-quick-view-url="${quickBase}/${session.id}/quick-view">Resumo</button><a class="inline-flex h-8 items-center rounded-md border border-slate-200 bg-white px-3 text-xs font-bold text-slate-700 hover:bg-slate-50" href="/dialysis/sessions/${session.id}">Ver sessão</a></div>` : '';

    return `
        <article class="min-h-[236px] rounded-lg border p-4 shadow-sm ${statusClasses[status] || statusClasses.available}" data-station-card data-station-id="${station.station.id}" data-status="${status}">
            <div class="flex items-start justify-between gap-3">
                <div><p class="text-xs font-bold uppercase text-slate-500">${escapeHtml(station.room?.code || 'Sala')}</p><h3 class="text-lg font-bold text-slate-950">${escapeHtml(station.station.code)}</h3></div>
                <span class="inline-flex items-center rounded-full bg-white px-2.5 py-1 text-xs font-bold ring-1 ring-slate-200">${escapeHtml(station.composite_status.label)}</span>
            </div>
            <div class="mt-3 space-y-2 text-sm">
                ${session ? `
                    <p class="truncate font-semibold text-slate-950">${escapeHtml(station.patient?.display_name || 'Paciente')}</p>
                    <p class="text-slate-500">Máquina ${escapeHtml(station.machine?.code || 'ausente')} · Sessão ${escapeHtml(session.number)}</p>
                    <div class="grid grid-cols-3 gap-2">
                        <div class="rounded-md bg-white/80 p-2 ring-1 ring-slate-200"><p class="text-[11px] font-bold uppercase text-slate-500">Tempo</p><p class="font-bold">${escapeHtml(session.elapsed_minutes ?? '-')} min</p></div>
                        <div class="rounded-md bg-white/80 p-2 ring-1 ring-slate-200"><p class="text-[11px] font-bold uppercase text-slate-500">PA</p><p class="font-bold">${escapeHtml(bp)}</p></div>
                        <div class="rounded-md bg-white/80 p-2 ring-1 ring-slate-200"><p class="text-[11px] font-bold uppercase text-slate-500">FC</p><p class="font-bold">${escapeHtml(station.latest_snapshot?.heart_rate ?? '-')}</p></div>
                    </div>
                    <div class="flex flex-wrap gap-2 text-xs font-semibold">
                        <span class="rounded-full bg-white px-2 py-1 ring-1 ring-slate-200">UF ${escapeHtml(session.achieved_ultrafiltration ?? '0')}</span>
                        <span class="rounded-full bg-white px-2 py-1 ring-1 ring-slate-200">${session.prescription_applied ? 'Prescrição aplicada' : 'Sem prescrição aplicada'}</span>
                        <span class="rounded-full bg-white px-2 py-1 ring-1 ring-slate-200">Kt/V ${escapeHtml(session.indicator?.ktv_daugirdas ?? '—')}</span>
                        <span class="rounded-full px-2 py-1 ${session.indicator?.lab_data_pending ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800'}">${escapeHtml(session.indicator?.lab_data_pending ? 'Lab pendente' : (session.indicator?.status_label || 'Adequação'))}</span>
                        ${session.prescription_override ? '<span class="rounded-full bg-amber-100 px-2 py-1 text-amber-800">Override</span>' : ''}
                    </div>
                ` : `
                    <p class="font-semibold text-slate-800">Livre para operação</p>
                    <p class="text-slate-500">${escapeHtml(station.machine?.name || 'Sem máquina vinculada')}</p>
                    <p class="text-xs leading-5 text-slate-500">${escapeHtml(station.station.resources || '')}</p>
                `}
            </div>
            <div class="mt-4 flex items-center justify-between gap-3">
                <div class="flex flex-wrap gap-1.5 text-xs font-bold">
                    ${alerts ? `<span class="rounded-full bg-amber-100 px-2 py-1 text-amber-800">${escapeHtml(alerts)} alerta(s)</span>` : ''}
                    ${critical ? `<span class="rounded-full bg-red-100 px-2 py-1 text-red-700">${escapeHtml(critical)} crítico(s)</span>` : ''}
                    ${station.station.isolation_capable ? '<span class="rounded-full bg-blue-100 px-2 py-1 text-blue-700">Isolamento</span>' : ''}
                </div>
                ${link}
            </div>
        </article>`;
}

function renderList(list, kind) {
    if (!list.length) return `<p class="text-sm text-slate-500">${kind === 'alert' ? 'Sem alertas ativos no filtro atual.' : 'Nenhum evento crítico aberto no filtro atual.'}</p>`;
    return list.map((item) => kind === 'alert'
        ? `<div class="rounded-md border border-slate-200 bg-slate-50 p-3"><p class="text-xs font-bold uppercase text-slate-500">${escapeHtml(item.level_label)} · ${escapeHtml(item.station || 'Estação')}</p><p class="mt-1 font-semibold text-slate-900">${escapeHtml(item.title)}</p><p class="mt-1 text-xs text-slate-500">${escapeHtml(item.patient || '')} · aberto há ${escapeHtml(item.duration_open || 0)} min</p></div>`
        : `<div class="rounded-md border border-red-100 bg-red-50/60 p-3"><p class="text-xs font-bold uppercase text-red-700">${escapeHtml(item.severity_label)} · ${escapeHtml(item.type)}</p><p class="mt-1 font-semibold text-slate-950">${escapeHtml(item.title)}</p><p class="mt-1 text-xs text-slate-600">${escapeHtml(item.patient || '')} · sessão ${escapeHtml(item.session || '-')}</p>${item.requires_medical_review ? '<p class="mt-2 text-xs font-bold text-red-700">Revisão médica pendente</p>' : ''}</div>`
    ).join('');
}

export function setupDialysisRoomDashboard() {
    const root = document.querySelector('[data-room-dashboard]');
    if (!root) return;

    const form = root.querySelector('[data-dashboard-filters]');
    const grid = root.querySelector('[data-stations-grid]');
    const error = root.querySelector('[data-dashboard-error]');
    const modal = root.querySelector('[data-room-dashboard-modal]');
    const modalBody = root.querySelector('[data-modal-body]');
    let timer = null;

    async function load() {
        try {
            error.classList.add('hidden');
            const response = await fetch(`${root.dataset.dataUrl}?${paramsFrom(form).toString()}`, { headers: { Accept: 'application/json' } });
            if (!response.ok) throw new Error('Falha ao atualizar dashboard.');
            const data = await response.json();
            Object.entries(data.kpis || {}).forEach(([key, kpi]) => {
                const node = root.querySelector(`[data-room-dashboard-kpi="${key}"] [data-kpi-value]`);
                if (node) node.textContent = kpi.value;
            });
            if (grid) grid.innerHTML = (data.stations || []).map(stationCard).join('');
            const alertList = root.querySelector('[data-alert-list]');
            const criticalList = root.querySelector('[data-critical-list]');
            if (alertList) alertList.innerHTML = renderList(data.alerts || [], 'alert');
            if (criticalList) criticalList.innerHTML = renderList(data.critical_events || [], 'critical');
            const last = root.querySelector('[data-last-updated]');
            if (last) last.textContent = fmtTime(data.last_updated_at);
        } catch (e) {
            error.textContent = e.message || 'Erro ao atualizar dashboard.';
            error.classList.remove('hidden');
        }
    }

    function schedule() {
        clearInterval(timer);
        const toggle = root.querySelector('[data-auto-refresh-toggle]');
        if (toggle?.checked) timer = setInterval(load, Number(root.dataset.refreshSeconds || 30) * 1000);
    }

    form?.addEventListener('change', () => load());
    root.querySelector('[data-refresh-button]')?.addEventListener('click', (event) => {
        event.preventDefault();
        load();
    });
    root.querySelector('[data-auto-refresh-toggle]')?.addEventListener('change', schedule);
    root.addEventListener('click', async (event) => {
        const button = event.target.closest('[data-quick-view-url]');
        if (!button) return;
        event.preventDefault();
        const response = await fetch(button.dataset.quickViewUrl, { headers: { Accept: 'application/json' } });
        if (!response.ok || !modal || !modalBody) return;
        const data = await response.json();
        modalBody.innerHTML = `
            <div class="space-y-4">
                <div><p class="text-xs font-bold uppercase text-slate-500">Paciente</p><h3 class="text-xl font-bold text-slate-950">${escapeHtml(data.patient.display_name)}</h3><p class="text-sm text-slate-500">${escapeHtml(data.patient.registration_number || '')} · ${escapeHtml(data.patient.age || '-')} anos</p></div>
                <div class="grid grid-cols-2 gap-3 text-sm">
                    <div class="rounded-md bg-slate-50 p-3"><b>Sessão</b><p>${escapeHtml(data.session.number)} · ${escapeHtml(data.session.status)}</p></div>
                    <div class="rounded-md bg-slate-50 p-3"><b>Máquina</b><p>${escapeHtml(data.machine.name || 'Ausente')}</p></div>
                    <div class="rounded-md bg-slate-50 p-3"><b>Prescrição</b><p>${escapeHtml(data.prescription.applied ? data.prescription.status : 'Não aplicada')}</p></div>
                    <div class="rounded-md bg-slate-50 p-3"><b>UF</b><p>${escapeHtml(data.session.achieved_ultrafiltration || '0')} / ${escapeHtml(data.session.target_ultrafiltration || '-')}</p></div>
                </div>
                <div><h4 class="font-bold text-slate-950">Últimos sinais</h4><p class="text-sm text-slate-600">PA ${escapeHtml(data.latest_snapshot?.systolic_bp || '-')}/${escapeHtml(data.latest_snapshot?.diastolic_bp || '-')} · FC ${escapeHtml(data.latest_snapshot?.heart_rate || '-')} · Temp ${escapeHtml(data.latest_snapshot?.temperature || '-')}</p></div>
                <div><h4 class="font-bold text-slate-950">Alertas e intercorrências</h4><p class="text-sm text-slate-600">${escapeHtml(data.alerts.length)} alerta(s) · ${escapeHtml(data.incidents.length)} intercorrência(s)</p></div>
            </div>`;
        modal.classList.remove('hidden');
    });
    root.querySelector('[data-modal-close]')?.addEventListener('click', (event) => {
        event.preventDefault();
        modal?.classList.add('hidden');
    });
    schedule();
}
