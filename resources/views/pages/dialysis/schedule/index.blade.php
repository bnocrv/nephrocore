<x-layouts.app title="Agenda Operacional HD" active="dialysis" :breadcrumbs="[['label' => 'Hemodiálise'], ['label' => 'Agenda operacional']]">
    <div class="space-y-6">
        <x-ui.page-intro
            eyebrow="Coordenação assistencial"
            title="Agenda operacional HD"
            description="Escalas fixas, encaixes, bloqueios e geração segura de sessões de hemodiálise."
            icon="calendar-days"
        >
            <x-ui.button :href="route('dialysis.schedule.board')" icon="layout-grid">Mapa operacional</x-ui.button>
            <x-ui.button :href="route('dialysis.schedule.capacity')" variant="secondary" icon="bar-chart-3">Capacidade</x-ui.button>
            <x-ui.button :href="route('dialysis.schedule-templates.create')" variant="secondary" icon="plus">Nova escala</x-ui.button>
        </x-ui.page-intro>

        <x-ui.card title="Gerar ocorrências" subtitle="Crie a agenda operacional para o período informado.">
            <form action="{{ route('dialysis.schedule.generate') }}" method="post" class="grid gap-3 md:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_auto]">
                @csrf
                <x-ui.input name="from" type="date" label="Gerar de" :value="$board['date']" />
                <x-ui.input name="until" type="date" label="Até" :value="now()->addDays(7)->toDateString()" />
                <div class="flex items-end">
                    <x-ui.button icon="refresh-cw">Gerar ocorrências</x-ui.button>
                </div>
            </form>
        </x-ui.card>

        <div class="grid gap-4 lg:grid-cols-3">
            @foreach($board['capacity'] as $item)
                <x-dialysis.schedule-shift-card :item="$item" />
            @endforeach
        </div>

        <x-dialysis.schedule-board-grid :board="$board" />
    </div>
</x-layouts.app>
