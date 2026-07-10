<x-layouts.app title="Editar Clínica" active="administration" :breadcrumbs="[['label'=>'Administração'],['label'=>'Clínicas','url'=>route('administration.clinics.index')],['label'=>$clinic->trade_name]]">
    @include('pages.administration.clinics._form')
</x-layouts.app>
