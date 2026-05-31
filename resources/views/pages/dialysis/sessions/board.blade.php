<x-layouts.app title="Board HD" active="dialysis">
    <div class="space-y-6">
        <header><p class="text-xs font-semibold uppercase text-slate-500">Centro de controle</p><h1 class="text-2xl font-semibold text-slate-950">Board operacional HD</h1></header>
        <div class="grid gap-4 md:grid-cols-6"><x-ui.stat-card label="Hoje" :value="$summary['today']" icon="calendar"/><x-ui.stat-card label="Aguardando" :value="$summary['waiting']" icon="clock"/><x-ui.stat-card label="Em andamento" :value="$summary['in_progress']" icon="activity"/><x-ui.stat-card label="Finalizadas" :value="$summary['completed']" icon="check-circle"/><x-ui.stat-card label="Intercorrência" :value="$summary['with_incident']" icon="alert-triangle"/><x-ui.stat-card label="Revisão" :value="$summary['review']" icon="shield-alert"/></div>
        @foreach($rooms as $room)<x-ui.card><h2 class="font-semibold">{{ $room->name }}</h2><div class="mt-4 grid gap-3 md:grid-cols-4 xl:grid-cols-6">@foreach($room->stations as $station)<x-dialysis.session-board-station :station="$station"/>@endforeach</div></x-ui.card>@endforeach
    </div>
</x-layouts.app>
