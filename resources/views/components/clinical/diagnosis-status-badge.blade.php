@props(['status'])
@php($label = \App\Modules\Clinical\Enums\DiagnosisStatus::tryFrom((string) $status)?->label() ?? 'Indefinido')
@php($tone = match((string) $status) {'confirmed' => 'bg-emerald-50 text-emerald-700 ring-emerald-200', 'suspected','monitoring' => 'bg-amber-50 text-amber-700 ring-amber-200', 'ruled_out','inactive' => 'bg-slate-50 text-slate-600 ring-slate-200', 'resolved' => 'bg-blue-50 text-blue-700 ring-blue-200', default => 'bg-slate-50 text-slate-600 ring-slate-200'})
<span {{ $attributes->merge(['class' => "inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold ring-1 {$tone}"]) }}>{{ $label }}</span>
