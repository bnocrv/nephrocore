@props(['relationship'])
@php($enum = $relationship instanceof \App\Modules\Clinical\Enums\PatientContactRelationshipType ? $relationship : \App\Modules\Clinical\Enums\PatientContactRelationshipType::tryFrom((string) $relationship))
<span class="inline-flex items-center rounded-full bg-slate-50 px-2.5 py-1 text-xs font-semibold text-slate-700 ring-1 ring-slate-200">{{ $enum?->label() ?? 'Outro' }}</span>
