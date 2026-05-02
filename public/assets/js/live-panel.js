/* NephroCore - Painel em Tempo Real via AJAX simples. */
document.addEventListener('DOMContentLoaded', function () {
    var grid = document.getElementById('livePanelGrid');
    var lastUpdate = document.getElementById('lastUpdate');
    var refreshButton = document.getElementById('refreshLivePanel');
    var fullscreenButton = document.getElementById('fullscreenButton');

    function escapeHtml(value) {
        return String(value || '').replace(/[&<>'"]/g, function (char) {
            return {'&': '&amp;', '<': '&lt;', '>': '&gt;', "'": '&#039;', '"': '&quot;'}[char];
        });
    }

    function statusClass(status) {
        return {
            agendada: 'status-scheduled',
            em_andamento: 'status-running',
            concluida: 'status-done',
            cancelada: 'status-cancelled'
        }[status] || 'status-scheduled';
    }

    function vitalClass(session) {
        if (session.systolic_pressure > 180 || session.temperature > 37.8 || session.heart_rate > 120) return 'critical';
        if (session.systolic_pressure !== null && session.systolic_pressure < 90) return 'warning';
        return '';
    }

    function render(data) {
        lastUpdate.textContent = data.updated_at || '--:--:--';
        if (!data.sessions || data.sessions.length === 0) {
            grid.innerHTML = '<div class="empty-live">Nenhuma sessão em andamento ou agendada para hoje.</div>';
            return;
        }

        grid.innerHTML = data.sessions.map(function (session) {
            var alerts = (session.alerts || []).map(function (a) { return '<span>' + escapeHtml(a) + '</span>'; }).join('');
            return '<article class="live-card ' + statusClass(session.status) + ' ' + vitalClass(session) + '">' +
                '<div class="live-card-head"><h3>' + escapeHtml(session.patient_name) + '</h3><span>' + escapeHtml(session.status) + '</span></div>' +
                '<div class="live-meta">Turno: ' + escapeHtml(session.shift) + ' | Cadeira: ' + escapeHtml(session.chair_number) + ' | Máquina: ' + escapeHtml(session.machine_number || '-') + '</div>' +
                '<div class="live-vitals">' +
                    '<div><small>PA</small><strong>' + escapeHtml(session.blood_pressure || '-') + '</strong></div>' +
                    '<div><small>FC</small><strong>' + escapeHtml(session.heart_rate || '-') + '</strong></div>' +
                    '<div><small>Temp.</small><strong>' + escapeHtml(session.temperature || '-') + '</strong></div>' +
                    '<div><small>Peso</small><strong>' + escapeHtml((session.pre_weight || '-') + ' / ' + (session.post_weight || '-')) + '</strong></div>' +
                '</div>' +
                '<div class="live-times">Início: ' + escapeHtml(session.start_time || '-') + ' | Fim: ' + escapeHtml(session.end_time || '-') + '</div>' +
                (alerts ? '<div class="live-alerts">' + alerts + '</div>' : '') +
            '</article>';
        }).join('');
        grid.classList.remove('pulse');
        void grid.offsetWidth;
        grid.classList.add('pulse');
    }

    function loadSessions() {
        fetch('api/live-sessions.php', {headers: {'Accept': 'application/json'}})
            .then(function (response) { return response.json(); })
            .then(function (data) { if (data.success) render(data); })
            .catch(function () { grid.innerHTML = '<div class="empty-live">Falha ao atualizar painel.</div>'; });
    }

    refreshButton.addEventListener('click', loadSessions);
    fullscreenButton.addEventListener('click', function () {
        if (!document.fullscreenElement) document.documentElement.requestFullscreen();
        else document.exitFullscreen();
    });

    loadSessions();
    setInterval(loadSessions, 10000);
});