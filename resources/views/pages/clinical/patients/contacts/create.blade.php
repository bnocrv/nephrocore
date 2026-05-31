<x-layouts.app title="Novo contato" active="clinical" :breadcrumbs="[['label' => 'Pacientes', 'href' => route('clinical.patients.index')], ['label' => $patient->display_name, 'href' => route('clinical.patients.show', $patient)], ['label' => 'Contatos', 'href' => route('clinical.patients.contacts.index', $patient)], ['label' => 'Novo']]">
    <form method="POST" action="{{ route('clinical.patients.contacts.store', $patient) }}" class="space-y-6">
        @csrf
        @include('pages.clinical.patients.contacts._form')
        <div class="flex justify-end gap-3">
            <x-ui.button :href="route('clinical.patients.contacts.index', $patient)" variant="secondary">Cancelar</x-ui.button>
            <x-ui.button icon="user-plus">Cadastrar contato</x-ui.button>
        </div>
    </form>
</x-layouts.app>
