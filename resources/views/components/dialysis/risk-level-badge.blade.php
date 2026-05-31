@props(['risk'])
@php($enum = $risk instanceof \App\Modules\Dialysis\Enums\DialysisRiskLevel ? $risk : \App\Modules\Dialysis\Enums\DialysisRiskLevel::tryFrom((string) $risk))
@php($tone = $enum?->tone() ?? 'slate')
<span class="inline-flex items-center rounded-full bg-{{ $tone }}-50 px-2.5 py-1 text-xs font-semibold text-{{ $tone }}-700 ring-1 ring-{{ $tone }}-200">{{ $enum?->label() ?? 'Risco' }}</span>
