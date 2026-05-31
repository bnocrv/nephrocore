<x-layouts.app title="Novo Paciente" active="clinical" :breadcrumbs="[['label' => 'Pacientes', 'href' => route('clinical.patients.index')], ['label' => 'Novo']]">
    <form method="POST" action="{{ route('clinical.patients.store') }}" class="space-y-6">
        @csrf
        @include('pages.clinical.patients._form')
        <div class="flex justify-end gap-2">
            <x-ui.button :href="route('clinical.patients.index')" variant="secondary">Cancelar</x-ui.button>
            <x-ui.button type="submit" icon="save">Cadastrar paciente</x-ui.button>
        </div>
    </form>
</x-layouts.app>
