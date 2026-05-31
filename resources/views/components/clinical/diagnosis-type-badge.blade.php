@props(['type'])
@php($label = \App\Modules\Clinical\Enums\DiagnosisType::tryFrom((string) $type)?->label() ?? 'Diagnóstico')
<span {{ $attributes->merge(['class' => 'inline-flex items-center rounded-full bg-sky-50 px-2.5 py-1 text-xs font-semibold text-sky-700 ring-1 ring-sky-200']) }}>{{ $label }}</span>
