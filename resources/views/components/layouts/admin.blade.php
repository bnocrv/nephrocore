@props([
    'title' => 'Painel administrativo',
    'breadcrumbs' => [],
])

<x-layouts.app :title="$title" :breadcrumbs="$breadcrumbs">
    @isset($actions)
        <x-slot:actions>{{ $actions }}</x-slot:actions>
    @endisset

    {{ $slot }}
</x-layouts.app>
