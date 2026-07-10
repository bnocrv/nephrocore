<x-layouts.app title="Nova Organização" active="administration" :breadcrumbs="[['label'=>'Administração'],['label'=>'Organizações','url'=>route('administration.organizations.index')],['label'=>'Nova']]">
    @include('pages.administration.organizations._form')
</x-layouts.app>
