<x-layouts.app title="Monitoramento HD" active="dialysis">
    <div class="space-y-6">
        <header class="flex flex-wrap items-end justify-between gap-3"><div><p class="text-xs font-semibold uppercase text-slate-500">Near real-time</p><h1 class="text-2xl font-semibold text-slate-950">Monitoramento clínico HD</h1><p class="text-sm text-slate-500">Sessões em andamento, snapshots e alertas ativos.</p></div><x-ui.button :href="route('dialysis.monitoring.board')" icon="activity">Board vivo</x-ui.button></header>
        <div class="grid gap-4 md:grid-cols-4"><x-ui.stat-card label="Monitoradas" :value="$summary['sessions']" icon="activity"/><x-ui.stat-card label="Alertas abertos" :value="$summary['open_alerts']" icon="bell"/><x-ui.stat-card label="Críticos" :value="$summary['critical_alerts']" icon="alert-triangle"/><x-ui.stat-card label="Pacientes atenção" :value="$summary['patients_attention']" icon="users"/></div>
        <x-ui.table :columns="['Paciente','Local','Últimos sinais','Alertas','Ações']">@foreach($sessions as $session)<x-dialysis.monitoring-session-row :session="$session"/>@endforeach</x-ui.table>
        {{ $sessions->links() }}
    </div>
</x-layouts.app>
