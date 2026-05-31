<x-layouts.app title="Editar máquina HD" active="dialysis">
    <form method="POST" action="{{ route('dialysis.machines.update', $machine) }}" class="space-y-6">
        @csrf @method('PUT')
        <header class="flex flex-wrap items-end justify-between gap-3"><div><h1 class="text-2xl font-semibold text-slate-950">Editar {{ $machine->display_name }}</h1><p class="text-sm text-slate-500">{{ $machine->location_label }}</p></div></header>
        @include('pages.dialysis.machines._form')
        <div class="flex justify-end gap-2"><x-ui.button :href="route('dialysis.machines.show', $machine)" variant="secondary">Cancelar</x-ui.button><x-ui.button icon="save">Salvar</x-ui.button></div>
    </form>
</x-layouts.app>
