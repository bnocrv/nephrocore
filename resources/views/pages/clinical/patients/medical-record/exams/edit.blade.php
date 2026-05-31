<x-layouts.app title="Editar solicitação de exames" active="clinical" :breadcrumbs="[['label'=>'Pacientes','href'=>route('clinical.patients.index')],['label'=>$patient->display_name,'href'=>route('clinical.patients.show',$patient)],['label'=>'Exames','href'=>route('clinical.patients.medical-record.exams.index',$patient)],['label'=>$examRequest->request_number]]">
    <form method="POST" action="{{ route('clinical.patients.medical-record.exams.update', [$patient, $examRequest]) }}" class="space-y-6">
        <div><h1 class="text-xl font-semibold text-slate-950">Editar solicitação {{ $examRequest->request_number }}</h1><p class="mt-1 text-sm text-slate-500">{{ $patient->display_name }}</p></div>
        @include('pages.clinical.patients.medical-record.exams._form')
    </form>
</x-layouts.app>
