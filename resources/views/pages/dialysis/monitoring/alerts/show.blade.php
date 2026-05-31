<x-layouts.app title="Alerta HD" active="dialysis">
    <div class="space-y-6">
        <header><p class="text-xs font-semibold uppercase text-slate-500">{{ $alert->patient?->display_name }}</p><h1 class="text-2xl font-semibold text-slate-950">{{ $alert->title }}</h1><x-dialysis.monitoring-alert-badge :level="$alert->alert_level"/></header>
        <x-ui.card><p>{{ $alert->message }}</p><p class="mt-2 text-sm text-slate-500">{{ $alert->display_status }} · aberto há {{ $alert->duration_open }} min</p></x-ui.card>
        <div class="flex gap-2">@can('acknowledge', $alert)<form method="POST" action="{{ route('dialysis.monitoring.alerts.acknowledge', $alert) }}">@csrf @method('PATCH')<x-ui.button variant="secondary">Reconhecer</x-ui.button></form>@endcan @can('resolve', $alert)<form method="POST" action="{{ route('dialysis.monitoring.alerts.resolve', $alert) }}">@csrf @method('PATCH')<input type="hidden" name="action_taken" value="Resolvido pela equipe"><x-ui.button>Resolver</x-ui.button></form>@endcan @can('dismiss', $alert)<form method="POST" action="{{ route('dialysis.monitoring.alerts.dismiss', $alert) }}">@csrf @method('PATCH')<x-ui.button variant="secondary">Descartar</x-ui.button></form>@endcan</div>
    </div>
</x-layouts.app>
