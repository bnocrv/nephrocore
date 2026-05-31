@props(['level'])
@php
    $enum = $level instanceof \App\Modules\Clinical\Enums\PatientDocumentConfidentiality ? $level : \App\Modules\Clinical\Enums\PatientDocumentConfidentiality::tryFrom((string) $level);
    $tone = [
        'normal' => 'bg-blue-50 text-blue-700 ring-blue-200',
        'restricted' => 'bg-violet-50 text-violet-700 ring-violet-200',
        'sensitive' => 'bg-red-50 text-red-700 ring-red-200',
    ][$enum?->value ?? 'normal'];
@endphp
<span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold ring-1 {{ $tone }}">{{ $enum?->label() ?? 'Normal' }}</span>
