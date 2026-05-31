<x-layouts.app title="Histórico técnico" active="dialysis">
    <div class="space-y-6">
        <header class="flex flex-wrap items-end justify-between gap-3"><div><h1 class="text-2xl font-semibold text-slate-950">Histórico técnico</h1><p class="text-sm text-slate-500">{{ $machine->display_name }}</p></div><x-ui.button :href="route('dialysis.machines.events.create', $machine)" icon="plus">Novo evento</x-ui.button></header>
        <div class="grid gap-3">@foreach($events as $event)<a href="{{ route('dialysis.machines.events.show', [$machine, $event]) }}"><x-dialysis.machine-event-card :event="$event"/></a>@endforeach</div>
        {{ $events->links() }}
    </div>
</x-layouts.app>
