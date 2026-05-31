@php
    $breadcrumbs = [
        ['label' => 'Dashboard', 'url' => route('home')],
        ['label' => 'Administração'],
        ['label' => 'Usuarios', 'url' => route('administration.users.index')],
        ['label' => $user->full_name],
    ];
@endphp

<x-layouts.app title="Editar Usuario" active="administration" :breadcrumbs="$breadcrumbs">
    <form method="POST" action="{{ route('administration.users.update', $user) }}">
        @csrf
        @method('PUT')
        @include('pages.administration.users._form', [
            'user' => $user,
            'roles' => $roles,
            'submitLabel' => 'Salvar alterações',
        ])
    </form>
</x-layouts.app>
