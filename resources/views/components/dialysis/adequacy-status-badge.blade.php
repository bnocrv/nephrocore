@props(['status'])
@php($enum = $status instanceof \App\Modules\Dialysis\Enums\DialysisAdequacyStatus ? $status : \App\Modules\Dialysis\Enums\DialysisAdequacyStatus::tryFrom((string) $status))
@php($tone = $enum?->tone() ?? 'slate')
<span {{ $attributes->merge(['class' => "inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold bg-{$tone}-50 text-{$tone}-700 ring-1 ring-{$tone}-200"]) }}>
    {{ $enum?->label() ?? 'Indicador' }}
</span>
