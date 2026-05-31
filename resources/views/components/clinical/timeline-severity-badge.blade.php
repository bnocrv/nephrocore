@props(['severity'])
@php
    $enum = $severity instanceof \App\Modules\Clinical\Enums\TimelineEventSeverity ? $severity : \App\Modules\Clinical\Enums\TimelineEventSeverity::tryFrom((string) $severity);
    $tone = ['info' => 'bg-blue-50 text-blue-700 ring-blue-200', 'warning' => 'bg-amber-50 text-amber-700 ring-amber-200', 'critical' => 'bg-red-50 text-red-700 ring-red-200'][$enum?->value ?? 'info'];
@endphp
<span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold ring-1 {{ $tone }}">{{ $enum?->label() ?? 'Informativo' }}</span>
