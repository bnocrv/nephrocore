<x-layouts.app title="Novo documento" active="clinical" :breadcrumbs="[['label' => 'Pacientes', 'href' => route('clinical.patients.index')], ['label' => $patient->display_name, 'href' => route('clinical.patients.show', $patient)], ['label' => 'Documentos', 'href' => route('clinical.patients.documents.index', $patient)], ['label' => 'Novo']]">
    <form method="POST" action="{{ route('clinical.patients.documents.store', $patient) }}" enctype="multipart/form-data" class="space-y-6">
        @csrf
        @include('pages.clinical.patients.documents._form')
        <div class="flex justify-end gap-3">
            <x-ui.button :href="route('clinical.patients.documents.index', $patient)" variant="secondary">Cancelar</x-ui.button>
            <x-ui.button icon="upload">Enviar documento</x-ui.button>
        </div>
    </form>
</x-layouts.app>
