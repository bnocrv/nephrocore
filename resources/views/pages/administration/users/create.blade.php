@php
    $breadcrumbs = [
        ['label' => 'Dashboard', 'url' => route('home')],
        ['label' => 'Administração'],
        ['label' => 'Usuarios', 'url' => route('administration.users.index')],
        ['label' => 'Novo usuario'],
    ];
@endphp

<x-layouts.app title="Novo Usuario" active="administration" :breadcrumbs="$breadcrumbs">
    <form method="POST" action="{{ route('administration.users.store') }}">
        @csrf
        @include('pages.administration.users._form', [
            'user' => null,
            'roles' => $roles,
            'submitLabel' => 'Criar usuario',
        ])
    </form>
</x-layouts.app>
