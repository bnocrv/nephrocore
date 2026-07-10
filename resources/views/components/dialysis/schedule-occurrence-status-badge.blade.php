@props(['status'])

@php($label = \App\Modules\Dialysis\Enums\HemodialysisOccurrenceStatus::tryFrom($status)?->label() ?? $status)

<span {{ $attributes->class('inline-flex items-center rounded-full border border-blue-200 bg-blue-50 px-2.5 py-1 text-xs font-bold text-blue-800') }}>
    {{ $label }}
</span>
