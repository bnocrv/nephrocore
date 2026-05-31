<x-layouts.app title="Editar documento" active="clinical" :breadcrumbs="[['label' => 'Pacientes', 'href' => route('clinical.patients.index')], ['label' => $patient->display_name, 'href' => route('clinical.patients.show', $patient)], ['label' => 'Documentos', 'href' => route('clinical.patients.documents.index', $patient)], ['label' => $document->title]]">
    <form method="POST" action="{{ route('clinical.patients.documents.update', [$patient, $document]) }}" class="space-y-6">
        @csrf
        @method('PUT')
        @include('pages.clinical.patients.documents._form')
        <div class="flex justify-end gap-3">
            <x-ui.button :href="route('clinical.patients.documents.show', [$patient, $document])" variant="secondary">Cancelar</x-ui.button>
            <x-ui.button icon="save">Salvar metadados</x-ui.button>
        </div>
    </form>
</x-layouts.app>
