@props(['status'])
@php
    $status = $status instanceof \BackedEnum ? $status->value : $status;
    $variant = match ($status) {
        'finalized' => 'success',
        'draft' => 'warning',
        'corrected' => 'info',
        'cancelled' => 'danger',
        default => 'neutral',
    };
    $label = \App\Modules\Clinical\Enums\SoapNoteStatus::tryFrom((string) $status)?->label() ?? 'Indefinido';
@endphp
<x-ui.badge :variant="$variant" dot>{{ $label }}</x-ui.badge>
