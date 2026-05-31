<x-layouts.app title="Evento técnico" active="dialysis">
    <div class="space-y-6">
        <header class="flex flex-wrap items-end justify-between gap-3"><div><h1 class="text-2xl font-semibold text-slate-950">{{ $event->title }}</h1><p class="text-sm text-slate-500">{{ $machine->display_name }} · {{ $event->display_type }}</p></div><x-ui.button :href="route('dialysis.machines.show', $machine)" variant="secondary" icon="arrow-left">Máquina</x-ui.button></header>
        <x-dialysis.machine-event-card :event="$event"/>
        <x-ui.card title="Detalhes">
            <dl class="grid gap-4 text-sm md:grid-cols-3">
                <div><dt class="text-slate-500">Status</dt><dd class="font-semibold">{{ $event->display_status }}</dd></div>
                <div><dt class="text-slate-500">Executado por</dt><dd class="font-semibold">{{ $event->performedBy?->full_name ?? '-' }}</dd></div>
                <div><dt class="text-slate-500">Próximo vencimento</dt><dd class="font-semibold">{{ $event->next_due_at?->format('d/m/Y H:i') ?? '-' }}</dd></div>
                <div><dt class="text-slate-500">Fornecedor</dt><dd class="font-semibold">{{ $event->vendor_name ?: '-' }}</dd></div>
                <div><dt class="text-slate-500">OS</dt><dd class="font-semibold">{{ $event->service_order_number ?: '-' }}</dd></div>
                <div><dt class="text-slate-500">Custo</dt><dd class="font-semibold">R$ {{ number_format((float) $event->cost, 2, ',', '.') }}</dd></div>
            </dl>
        </x-ui.card>
        @if(! $event->resolved_at)
            <x-ui.card title="Resolver evento">
                <form method="POST" action="{{ route('dialysis.machines.events.resolve', [$machine, $event]) }}" class="space-y-3">@csrf @method('PATCH')<textarea name="resolution_notes" class="min-h-28 w-full rounded-[var(--nc-radius-sm)] border border-slate-200 p-3 text-sm" placeholder="Notas de resolução"></textarea><x-ui.button icon="check-circle">Resolver</x-ui.button></form>
            </x-ui.card>
        @endif
    </div>
</x-layouts.app>
