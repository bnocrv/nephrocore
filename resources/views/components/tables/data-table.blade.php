@props(['columns' => []])

<x-ui.table :columns="$columns" {{ $attributes }}>
    {{ $slot }}
</x-ui.table>
