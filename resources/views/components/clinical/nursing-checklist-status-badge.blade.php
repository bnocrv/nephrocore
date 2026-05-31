@props(['status'])
@php
    $tone = match((string) $status) {
        'completed' => 'success',
        'blocked', 'failed' => 'danger',
        'cancelled' => 'neutral',
        'in_progress' => 'info',
        default => 'warning',
    };
    $label = \App\Modules\NursingChecklists\Enums\NursingChecklistRunStatus::tryFrom((string) $status)?->label()
        ?? \App\Modules\NursingChecklists\Enums\NursingChecklistItemStatus::tryFrom((string) $status)?->label()
        ?? 'Pendente';
@endphp
<x-ui.badge :variant="$tone">{{ $label }}</x-ui.badge>
