@props(['priority' => 'medium'])
@php($classes = ['critical' => 'bg-rose-100 text-rose-800', 'high' => 'bg-amber-100 text-amber-800', 'medium' => 'bg-sky-100 text-sky-800', 'low' => 'bg-slate-100 text-slate-700'][$priority] ?? 'bg-slate-100 text-slate-700')
<span {{ $attributes->merge(['class' => "inline-flex items-center rounded-full px-2 py-1 text-xs font-semibold {$classes}"]) }}>
    {{ \App\Modules\ClinicalProtocols\Enums\ClinicalProtocolPriority::tryFrom((string) $priority)?->label() ?? 'Média' }}
</span>
