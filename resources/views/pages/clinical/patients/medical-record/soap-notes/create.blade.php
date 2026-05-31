<x-layouts.app title="Nova Evolução SOAP" active="clinical" :breadcrumbs="[['label' => 'Pacientes', 'href' => route('clinical.patients.index')], ['label' => $patient->display_name, 'href' => route('clinical.patients.show', $patient)], ['label' => 'Evoluções SOAP', 'href' => route('clinical.patients.medical-record.soap-notes.index', $patient)], ['label' => 'Nova']]">
    <form method="POST" action="{{ route('clinical.patients.medical-record.soap-notes.store', $patient) }}">
        @csrf
        @include('pages.clinical.patients.medical-record.soap-notes._form')
    </form>
</x-layouts.app>
