@props(['status'])
@php($tone=['open'=>'bg-emerald-100 text-emerald-800','pending'=>'bg-amber-100 text-amber-800','closed'=>'bg-slate-100 text-slate-700','cancelled'=>'bg-rose-100 text-rose-800'][$status] ?? 'bg-slate-100 text-slate-700')
<span {{ $attributes->merge(['class'=>"inline-flex rounded-full px-2 py-1 text-xs font-semibold {$tone}"]) }}>{{ \App\Modules\NursingSAE\Enums\NursingSAEStatus::tryFrom((string)$status)?->label() ?? 'SAE' }}</span>
