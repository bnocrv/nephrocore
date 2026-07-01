<x-layouts.app title="Capacidade HD" active="dialysis" :breadcrumbs="[['label' => 'Hemodiálise'], ['label' => 'Capacidade HD']]">
    <div class="space-y-6">
        <x-ui.page-intro
            eyebrow="Planejamento operacional"
            title="Capacidade e ocupação HD"
            description="Distribuição de ocupação por turno para apoiar encaixes, bloqueios e planejamento da sala."
            icon="bar-chart-3"
        >
            <x-ui.button :href="route('dialysis.schedule.index')" variant="secondary" icon="arrow-left">Agenda</x-ui.button>
            <x-ui.button :href="route('dialysis.schedule.board')" icon="layout-grid">Mapa operacional</x-ui.button>
        </x-ui.page-intro>

        <div class="grid gap-4 lg:grid-cols-3">
            @foreach($capacity as $item)
                <x-dialysis.schedule-occupancy-card :item="$item" />
            @endforeach
        </div>
    </div>
</x-layouts.app>
