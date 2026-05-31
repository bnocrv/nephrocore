@props(['status'])
@php
    $enum = $status instanceof \App\Modules\Clinical\Enums\PatientDocumentStatus ? $status : \App\Modules\Clinical\Enums\PatientDocumentStatus::tryFrom((string) $status);
    $tone = [
        'pending_review' => 'bg-amber-50 text-amber-700 ring-amber-200',
        'approved' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
        'rejected' => 'bg-red-50 text-red-700 ring-red-200',
        'expired' => 'bg-slate-100 text-slate-700 ring-slate-200',
        'archived' => 'bg-zinc-100 text-zinc-700 ring-zinc-200',
    ][$enum?->value ?? 'pending_review'];
@endphp
<span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold ring-1 {{ $tone }}">{{ $enum?->label() ?? 'Pendente' }}</span>
