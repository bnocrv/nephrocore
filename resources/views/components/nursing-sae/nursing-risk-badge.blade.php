@props(['classification'=>'low'])
@php($tone=['critical'=>'bg-rose-100 text-rose-800','high'=>'bg-amber-100 text-amber-800','moderate'=>'bg-sky-100 text-sky-800','low'=>'bg-emerald-100 text-emerald-800'][$classification] ?? 'bg-slate-100 text-slate-700')
<span {{ $attributes->merge(['class'=>"inline-flex rounded-full px-2 py-1 text-xs font-semibold {$tone}"]) }}>{{ \App\Modules\NursingSAE\Enums\NursingRiskClassification::tryFrom((string)$classification)?->label() ?? 'Baixo' }}</span>
