@props(['severity'])

@php
    $variant = [
        'info' => 'info',
        'notice' => 'neutral',
        'warning' => 'warning',
        'critical' => 'danger',
    ][$severity] ?? 'neutral';
@endphp

<x-ui.badge :variant="$variant" dot>{{ str($severity)->headline() }}</x-ui.badge>
