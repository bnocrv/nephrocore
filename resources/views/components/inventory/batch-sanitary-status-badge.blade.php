@props(['batch'])
@php($status = $batch->recallItems()->whereHas('recall', fn ($q) => $q->open())->exists() ? 'recall' : ($batch->status?->value ?? $batch->status))
@php($tone = ['recall' => 'bg-red-100 text-red-700','quarantined' => 'bg-amber-100 text-amber-700','blocked' => 'bg-red-100 text-red-700','depleted' => 'bg-slate-100 text-slate-700','available' => 'bg-emerald-100 text-emerald-700'][$status] ?? 'bg-slate-100 text-slate-700')
<span class="inline-flex rounded px-2 py-1 text-xs font-semibold {{ $tone }}">{{ $status === 'recall' ? 'Recall aberto' : ($batch->status?->label() ?? $status) }}</span>
