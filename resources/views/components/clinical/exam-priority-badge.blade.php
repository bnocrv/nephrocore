@props(['priority'])
@php($enum = \App\Modules\Clinical\Enums\ExamRequestPriority::tryFrom((string) $priority))
@php($variant = match((string) $priority) {'emergency'=>'danger','urgent'=>'warning','priority'=>'info', default=>'neutral'})
<x-ui.badge :variant="$variant">{{ $enum?->label() ?? 'Rotina' }}</x-ui.badge>
