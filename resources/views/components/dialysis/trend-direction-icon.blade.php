@props(['trend'])
@php($enum = $trend instanceof \App\Modules\Dialysis\Enums\DialysisTrendDirection ? $trend : \App\Modules\Dialysis\Enums\DialysisTrendDirection::tryFrom((string) $trend))
<span class="inline-flex items-center gap-1 text-sm font-semibold text-{{ $enum?->tone() ?? 'slate' }}-700">
    <x-ui.icon :name="$enum?->arrow() ?? 'circle'" class="h-4 w-4"/> {{ $enum?->label() ?? 'Tendência' }}
</span>
