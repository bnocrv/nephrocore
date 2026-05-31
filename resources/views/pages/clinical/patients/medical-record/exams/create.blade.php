<x-layouts.app title="Nova solicitação de exames" active="clinical" :breadcrumbs="[['label'=>'Pacientes','href'=>route('clinical.patients.index')],['label'=>$patient->display_name,'href'=>route('clinical.patients.show',$patient)],['label'=>'Exames','href'=>route('clinical.patients.medical-record.exams.index',$patient)],['label'=>'Nova']]">
    <form method="POST" action="{{ route('clinical.patients.medical-record.exams.store', $patient) }}" class="space-y-6">
        <div><h1 class="text-xl font-semibold text-slate-950">Nova solicitação de exames</h1><p class="mt-1 text-sm text-slate-500">{{ $patient->display_name }}</p></div>
        @include('pages.clinical.patients.medical-record.exams._form')
    </form>
</x-layouts.app>
