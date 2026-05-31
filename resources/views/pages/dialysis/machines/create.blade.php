<x-layouts.app title="Nova máquina HD" active="dialysis">
    <form method="POST" action="{{ route('dialysis.machines.store') }}" class="space-y-6">
        @csrf
        <header class="flex flex-wrap items-end justify-between gap-3"><div><h1 class="text-2xl font-semibold text-slate-950">Nova máquina de hemodiálise</h1><p class="text-sm text-slate-500">Cadastro técnico-operacional preparado para manutenção, calibração e TDMS futuro.</p></div></header>
        @include('pages.dialysis.machines._form')
        <div class="flex justify-end gap-2"><x-ui.button :href="route('dialysis.machines.index')" variant="secondary">Cancelar</x-ui.button><x-ui.button icon="save">Salvar</x-ui.button></div>
    </form>
</x-layouts.app>
