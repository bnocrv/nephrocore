<x-layouts.app title="Máquina HD" active="dialysis">
    <div class="space-y-6">
        <header class="flex flex-wrap items-start justify-between gap-3">
            <div><p class="text-xs font-semibold uppercase text-slate-500">Ficha técnica</p><h1 class="mt-1 text-2xl font-semibold text-slate-950">{{ $machine->display_name }}</h1><p class="mt-1 text-sm text-slate-500">{{ $machine->location_label }} · Série {{ $machine->serial_number }}</p></div>
            <div class="flex flex-wrap gap-2">
                <x-ui.button :href="route('dialysis.machines.edit', $machine)" variant="secondary" icon="pencil">Editar</x-ui.button>
                <x-ui.button :href="route('dialysis.machines.events.create', $machine)" icon="plus">Novo evento</x-ui.button>
            </div>
        </header>
        <x-dialysis.machine-maintenance-alert :machine="$machine"/>
        <x-dialysis.machine-card :machine="$machine"/>
        <div class="grid gap-6 xl:grid-cols-[1fr_0.85fr]">
            <div class="space-y-6">
                <x-dialysis.machine-technical-summary :machine="$machine"/>
                <x-ui.card title="Status e localização">
                    <dl class="grid gap-4 text-sm md:grid-cols-3">
                        <div><dt class="text-slate-500">Status</dt><dd><x-dialysis.machine-status-badge :status="$machine->status"/></dd></div>
                        <div><dt class="text-slate-500">Disponibilidade</dt><dd><x-dialysis.machine-availability-badge :machine="$machine"/></dd></div>
                        <div><dt class="text-slate-500">Integração</dt><dd class="font-semibold">{{ $machine->supports_tdms ? 'Habilitada' : 'Não habilitada' }}</dd></div>
                        <div><dt class="text-slate-500">Setor</dt><dd class="font-semibold">{{ $machine->sector?->name ?? '-' }}</dd></div>
                        <div><dt class="text-slate-500">Sala</dt><dd class="font-semibold">{{ $machine->room?->name ?? '-' }}</dd></div>
                        <div><dt class="text-slate-500">Posição</dt><dd class="font-semibold">{{ $machine->station?->code ?? '-' }}</dd></div>
                    </dl>
                </x-ui.card>
            </div>
            <x-ui.card title="Ações rápidas">
                <div class="space-y-3">
                    <form method="POST" action="{{ route('dialysis.machines.block', $machine) }}" class="flex gap-2">@csrf @method('PATCH')<input name="block_reason" placeholder="Motivo" class="min-w-0 flex-1 rounded-[var(--nc-radius-sm)] border border-slate-200 px-3 text-sm"><x-ui.button variant="secondary" icon="lock">Bloquear</x-ui.button></form>
                    <form method="POST" action="{{ route('dialysis.machines.unblock', $machine) }}">@csrf @method('PATCH')<x-ui.button variant="secondary" icon="unlock">Desbloquear</x-ui.button></form>
                    <form method="POST" action="{{ route('dialysis.machines.status', $machine) }}" class="grid gap-2 sm:grid-cols-[1fr_auto]">@csrf @method('PATCH')<select name="status" class="rounded-[var(--nc-radius-sm)] border border-slate-200 px-3 py-2 text-sm">@foreach(\App\Modules\Dialysis\Enums\DialysisMachineStatus::cases() as $status)<option value="{{ $status->value }}" @selected($machine->status === $status->value)>{{ $status->label() }}</option>@endforeach</select><x-ui.button icon="activity">Atualizar</x-ui.button></form>
                    <form method="POST" action="{{ route('dialysis.machines.retire', $machine) }}">@csrf @method('PATCH')<x-ui.button variant="danger" icon="archive">Aposentar</x-ui.button></form>
                </div>
            </x-ui.card>
        </div>
        <x-ui.card title="Eventos recentes">
            <div class="grid gap-3 md:grid-cols-2">
                @forelse($machine->events as $event)<a href="{{ route('dialysis.machines.events.show', [$machine, $event]) }}"><x-dialysis.machine-event-card :event="$event"/></a>@empty<p class="text-sm text-slate-500">Sem eventos técnicos registrados.</p>@endforelse
            </div>
            <div class="mt-4"><x-ui.button :href="route('dialysis.machines.events.index', $machine)" variant="secondary">Ver histórico completo</x-ui.button></div>
        </x-ui.card>
    </div>
</x-layouts.app>
