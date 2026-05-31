<x-layouts.app title="Editar contato" active="clinical" :breadcrumbs="[['label' => 'Pacientes', 'href' => route('clinical.patients.index')], ['label' => $patient->display_name, 'href' => route('clinical.patients.show', $patient)], ['label' => 'Contatos', 'href' => route('clinical.patients.contacts.index', $patient)], ['label' => $contact->display_name]]">
    <form method="POST" action="{{ route('clinical.patients.contacts.update', [$patient, $contact]) }}" class="space-y-6">
        @csrf
        @method('PUT')
        @include('pages.clinical.patients.contacts._form')
        <div class="flex justify-end gap-3">
            <x-ui.button :href="route('clinical.patients.contacts.show', [$patient, $contact])" variant="secondary">Cancelar</x-ui.button>
            <x-ui.button icon="save">Salvar contato</x-ui.button>
        </div>
    </form>
</x-layouts.app>
