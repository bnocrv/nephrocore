<x-layouts.app title="Mapa Operacional HD" active="dialysis" :breadcrumbs="[['label' => 'Hemodiálise'], ['label' => 'Mapa operacional']]">
    <div class="space-y-6">
        <x-ui.page-intro
            eyebrow="Mapa operacional"
            title="Ocupação por cadeira e turno"
            description="Visualize a distribuição das sessões previstas por posição, sala e turno."
            icon="layout-grid"
        >
            <x-ui.button :href="route('dialysis.schedule.index')" variant="secondary" icon="arrow-left">Agenda</x-ui.button>
            <x-ui.button :href="route('dialysis.schedule.capacity')" icon="bar-chart-3">Capacidade</x-ui.button>
        </x-ui.page-intro>

        <x-dialysis.schedule-board-grid :board="$board" />
    </div>
</x-layouts.app>
