<x-layouts.app title="Board Monitoramento HD" active="dialysis">
    <div class="space-y-6" data-refresh-url="{{ route('dialysis.monitoring.index') }}">
        <header><p class="text-xs font-semibold uppercase text-slate-500">Centro de controle</p><h1 class="text-2xl font-semibold text-slate-950">Board vivo de monitoramento</h1></header>
        <div class="grid gap-4 md:grid-cols-4"><x-ui.stat-card label="Monitoradas" :value="$summary['sessions']" icon="activity"/><x-ui.stat-card label="Abertos" :value="$summary['open_alerts']" icon="bell"/><x-ui.stat-card label="Críticos" :value="$summary['critical_alerts']" icon="alert-triangle"/><x-ui.stat-card label="Atenção" :value="$summary['patients_attention']" icon="users"/></div>
        @foreach($rooms as $room)<x-ui.card><h2 class="font-semibold">{{ $room->name }}</h2><div class="mt-4 grid gap-3 md:grid-cols-4 xl:grid-cols-6">@foreach($room->stations as $station)<x-dialysis.monitoring-board-station :station="$station"/>@endforeach</div></x-ui.card>@endforeach
        <script>setTimeout(() => window.location.reload(), 30000)</script>
    </div>
</x-layouts.app>
