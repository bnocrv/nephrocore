<x-layouts.app title="Nova Unidade" active="administration" :breadcrumbs="[['label'=>'Administração'],['label'=>'Unidades','url'=>route('administration.units.index')],['label'=>'Nova']]">
    @include('pages.administration.units._form')
</x-layouts.app>
