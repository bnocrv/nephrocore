<x-layouts.app title="Editar Unidade" active="administration" :breadcrumbs="[['label'=>'Administração'],['label'=>'Unidades','url'=>route('administration.units.index')],['label'=>$unit->name]]">
    @include('pages.administration.units._form')
</x-layouts.app>
