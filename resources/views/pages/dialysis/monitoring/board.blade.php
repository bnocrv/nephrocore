<x-layouts.app title="Board Monitoramento HD" active="dialysis" :breadcrumbs="[['label' => 'Hemodiálise'], ['label' => 'Monitoramento']]">
    <div class="space-y-6" data-refresh-url="{{ route('dialysis.monitoring.index') }}" data-auto-refresh-seconds="30">
        <x-ui.page-intro
            eyebrow="Centro de controle"
            title="Board vivo de monitoramento"
            description="Acompanhe sessões monitoradas, alertas abertos e pacientes que exigem atenção da equipe."
            icon="monitor-dot"
        >
            <x-ui.button :href="route('dialysis.monitoring.index')" variant="secondary" icon="list">Lista</x-ui.button>
            <x-ui.button :href="route('dialysis.room-dashboard.index')" icon="activity">Sala HD</x-ui.button>
        </x-ui.page-intro>

        <div class="grid gap-4 md:grid-cols-4">
            <x-ui.stat-card label="Monitoradas" :value="$summary['sessions']" icon="activity" />
            <x-ui.stat-card label="Abertos" :value="$summary['open_alerts']" icon="bell" />
            <x-ui.stat-card label="Críticos" :value="$summary['critical_alerts']" icon="alert-triangle" />
            <x-ui.stat-card label="Atenção" :value="$summary['patients_attention']" icon="users" />
        </div>

        @forelse ($rooms as $room)
            <x-ui.card :title="$room->name" subtitle="Status das posições e monitorização ativa por sala.">
                <div class="mt-4 grid gap-3 md:grid-cols-4 xl:grid-cols-6">
                    @foreach ($room->stations as $station)
                        <x-dialysis.monitoring-board-station :station="$station" />
                    @endforeach
                </div>
            </x-ui.card>
        @empty
            <x-ui.empty-state icon="monitor-dot" title="Sem salas monitoradas" description="As posições aparecem aqui quando houver estrutura HD disponível para a unidade." />
        @endforelse
    </div>
</x-layouts.app>
