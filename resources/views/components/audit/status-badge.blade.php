@props(['status'])

@php
    $variant = [
        'success' => 'success',
        'failed' => 'danger',
        'blocked' => 'warning',
    ][$status] ?? 'neutral';
@endphp

<x-ui.badge :variant="$variant" dot>{{ str($status)->headline() }}</x-ui.badge>
