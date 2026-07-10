<x-layouts.app title="Nova Clínica" active="administration" :breadcrumbs="[['label'=>'Administração'],['label'=>'Clínicas','url'=>route('administration.clinics.index')],['label'=>'Nova']]">
    @include('pages.administration.clinics._form')
</x-layouts.app>
