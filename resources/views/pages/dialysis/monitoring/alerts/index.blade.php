<x-layouts.app title="Alertas HD" active="dialysis">
    <div class="space-y-6">
        <header><h1 class="text-2xl font-semibold text-slate-950">Alertas de monitoramento HD</h1></header>
        <x-ui.card><form class="grid gap-3 md:grid-cols-4"><x-ui.select name="level" label="Nível"><option value="">Todos</option>@foreach($levels as $level)<option value="{{ $level->value }}" @selected(request('level')===$level->value)>{{ $level->label() }}</option>@endforeach</x-ui.select><x-ui.select name="status" label="Status"><option value="">Todos</option>@foreach($statuses as $status)<option value="{{ $status->value }}" @selected(request('status')===$status->value)>{{ $status->label() }}</option>@endforeach</x-ui.select><div class="flex items-end"><x-ui.button icon="search">Filtrar</x-ui.button></div></form></x-ui.card>
        <div class="grid gap-4 lg:grid-cols-2">@foreach($alerts as $alert)<a href="{{ route('dialysis.monitoring.alerts.show', $alert) }}"><x-dialysis.monitoring-alert-card :alert="$alert"/></a>@endforeach</div>
        {{ $alerts->links() }}
    </div>
</x-layouts.app>
