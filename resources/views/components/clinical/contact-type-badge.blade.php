@props(['type'])
@php
    $enum = $type instanceof \App\Modules\Clinical\Enums\PatientContactType ? $type : \App\Modules\Clinical\Enums\PatientContactType::tryFrom((string) $type);
    $tone = [
        'family' => 'bg-blue-50 text-blue-700 ring-blue-200',
        'legal_responsible' => 'bg-purple-50 text-purple-700 ring-purple-200',
        'financial_responsible' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
        'emergency' => 'bg-red-50 text-red-700 ring-red-200',
        'caregiver' => 'bg-amber-50 text-amber-700 ring-amber-200',
        'companion' => 'bg-cyan-50 text-cyan-700 ring-cyan-200',
        'other' => 'bg-slate-50 text-slate-700 ring-slate-200',
    ][$enum?->value ?? 'other'];
@endphp
<span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold ring-1 {{ $tone }}">{{ $enum?->label() ?? 'Contato' }}</span>
