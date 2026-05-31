<x-layouts.app title="Manutenção HD" active="dialysis">
    <div class="space-y-6">
        <header class="flex flex-wrap items-end justify-between gap-3"><div><h1 class="text-2xl font-semibold text-slate-950">Painel de manutenção</h1><p class="text-sm text-slate-500">Preventivas, calibrações, eventos abertos, custos e máquinas críticas.</p></div><x-ui.button :href="route('dialysis.machines.index')" variant="secondary" icon="arrow-left">Máquinas</x-ui.button></header>
        <div class="grid gap-4 md:grid-cols-3 xl:grid-cols-6">
            <x-ui.stat-card label="Ativas" :value="$summary['total']" icon="cpu"/>
            <x-ui.stat-card label="Disponíveis" :value="$summary['available']" icon="check-circle"/>
            <x-ui.stat-card label="Bloqueadas" :value="$summary['blocked']" icon="lock"/>
            <x-ui.stat-card label="Preventivas vencidas" :value="$summary['maintenance_due']" icon="wrench"/>
            <x-ui.stat-card label="Calibrações vencidas" :value="$summary['calibration_due']" icon="gauge"/>
            <x-ui.stat-card label="Críticos" :value="$summary['critical_events']" icon="alert-triangle"/>
        </div>
        <div class="grid gap-6 xl:grid-cols-2">
            <x-ui.card title="Manutenções vencidas"><div class="space-y-3">@forelse($data['maintenance_due'] as $machine)<a href="{{ route('dialysis.machines.show', $machine) }}"><x-dialysis.machine-card :machine="$machine"/></a>@empty<p class="text-sm text-slate-500">Nenhuma preventiva vencida.</p>@endforelse</div></x-ui.card>
            <x-ui.card title="Calibrações vencidas"><div class="space-y-3">@forelse($data['calibration_due'] as $machine)<a href="{{ route('dialysis.machines.show', $machine) }}"><x-dialysis.machine-card :machine="$machine"/></a>@empty<p class="text-sm text-slate-500">Nenhuma calibração vencida.</p>@endforelse</div></x-ui.card>
            <x-ui.card title="Eventos abertos"><div class="space-y-3">@forelse($data['open_events'] as $event)<a href="{{ route('dialysis.machines.events.show', [$event->machine, $event]) }}"><x-dialysis.machine-event-card :event="$event"/></a>@empty<p class="text-sm text-slate-500">Nenhum evento aberto.</p>@endforelse</div></x-ui.card>
            <x-ui.card title="Custos registrados"><p class="text-3xl font-bold text-slate-950">R$ {{ number_format((float) $data['costs'], 2, ',', '.') }}</p><p class="mt-1 text-sm text-slate-500">Somatório dos eventos técnicos cadastrados.</p></x-ui.card>
        </div>
    </div>
</x-layouts.app>
