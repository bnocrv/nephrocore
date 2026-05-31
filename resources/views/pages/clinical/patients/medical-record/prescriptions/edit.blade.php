<x-layouts.app title="Editar Prescrição" active="clinical" :breadcrumbs="[['label'=>'Pacientes','href'=>route('clinical.patients.index')],['label'=>$patient->display_name,'href'=>route('clinical.patients.show',$patient)],['label'=>'Prescrições','href'=>route('clinical.patients.medical-record.prescriptions.index',$patient)],['label'=>'Editar']]">
    <form method="POST" action="{{ route('clinical.patients.medical-record.prescriptions.update',[$patient,$prescription]) }}">@csrf @method('PUT') @include('pages.clinical.patients.medical-record.prescriptions._form')</form>
</x-layouts.app>
