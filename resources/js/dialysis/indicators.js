const escapeHtml = (value) => String(value ?? '')
    .replaceAll('&', '&amp;')
    .replaceAll('<', '&lt;')
    .replaceAll('>', '&gt;')
    .replaceAll('"', '&quot;')
    .replaceAll("'", '&#039;');

function renderMiniChart(node, points) {
    if (!points.length) {
        node.innerHTML = '<p class="text-sm text-slate-500">Sem pontos históricos para gráfico.</p>';
        return;
    }

    const max = Math.max(1.4, ...points.map((p) => Number(p.ktv || 0)));
    node.innerHTML = `
        <div class="flex h-36 items-end gap-2 rounded-lg bg-slate-50 p-3">
            ${points.map((p) => `<div class="flex flex-1 flex-col items-center gap-1"><div class="w-full rounded-t bg-emerald-500" style="height:${Math.max(4, (Number(p.ktv || 0) / max) * 110)}px"></div><span class="text-[10px] text-slate-500">${escapeHtml(p.label || '')}</span></div>`).join('')}
        </div>`;
}

export function setupDialysisIndicators() {
    document.querySelectorAll('[data-ktv-chart]').forEach((node) => {
        renderMiniChart(node, JSON.parse(node.dataset.points || '[]'));
    });

    document.querySelectorAll('[data-ktv-distribution]').forEach((node) => {
        const points = JSON.parse(node.dataset.points || '{}');
        const total = Object.values(points).reduce((sum, value) => sum + Number(value || 0), 0) || 1;
        node.innerHTML = Object.entries(points).map(([label, count]) => `
            <div class="space-y-1">
                <div class="flex justify-between text-sm"><span>${escapeHtml(label)}</span><strong>${escapeHtml(count)}</strong></div>
                <div class="h-2 rounded-full bg-slate-100"><div class="h-2 rounded-full bg-teal-500" style="width:${(Number(count) / total) * 100}%"></div></div>
            </div>
        `).join('');
    });

    document.querySelectorAll('[data-formula-disclosure]').forEach((node) => {
        node.addEventListener('toggle', () => node.classList.toggle('bg-white', node.open));
    });
}
