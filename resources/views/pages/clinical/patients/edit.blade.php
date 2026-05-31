<x-layouts.app title="Editar Paciente" active="clinical" :breadcrumbs="[['label' => 'Pacientes', 'href' => route('clinical.patients.index')], ['label' => $patient->display_name]]">
    <form method="POST" action="{{ route('clinical.patients.update', $patient) }}" class="space-y-6">
        @csrf
        @method('PUT')
        @include('pages.clinical.patients._form')
        <div class="flex justify-end gap-2">
            <x-ui.button :href="route('clinical.patients.show', $patient)" variant="secondary">Cancelar</x-ui.button>
            <x-ui.button type="submit" icon="save">Salvar alterações</x-ui.button>
        </div>
    </form>
</x-layouts.app>
