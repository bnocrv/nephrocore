<x-layouts.app title="Editar Evolução SOAP" active="clinical" :breadcrumbs="[['label' => 'Pacientes', 'href' => route('clinical.patients.index')], ['label' => $patient->display_name, 'href' => route('clinical.patients.show', $patient)], ['label' => 'Evoluções SOAP', 'href' => route('clinical.patients.medical-record.soap-notes.index', $patient)], ['label' => 'Editar']]">
    <form method="POST" action="{{ route('clinical.patients.medical-record.soap-notes.update', [$patient, $soapNote]) }}">
        @csrf
        @method('PUT')
        @include('pages.clinical.patients.medical-record.soap-notes._form')
    </form>
</x-layouts.app>
