<x-layouts.app title="Editar Organização" active="administration" :breadcrumbs="[['label'=>'Administração'],['label'=>'Organizações','url'=>route('administration.organizations.index')],['label'=>$organization->trade_name]]">
    @include('pages.administration.organizations._form')
</x-layouts.app>
