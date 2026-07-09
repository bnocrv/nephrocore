@props(['metric'])

@php
    $tones = [
        'primary' => 'bg-teal-50 text-teal-700 ring-teal-100',
        'blue' => 'bg-blue-50 text-blue-700 ring-blue-100',
        'emerald' => 'bg-emerald-50 text-emerald-700 ring-emerald-100',
        'amber' => 'bg-amber-50 text-amber-700 ring-amber-100',
        'red' => 'bg-red-50 text-red-700 ring-red-100',
        'slate' => 'bg-slate-100 text-slate-700 ring-slate-200',
    ][$metric['tone'] ?? 'primary'] ?? 'bg-blue-50 text-blue-700 ring-blue-100';
@endphp

<article {{ $attributes->merge(['class' => 'nc-card nc-transition h-full p-4 hover:-translate-y-0.5 hover:border-[var(--nc-border-strong)] hover:shadow-[var(--nc-shadow-sm)]']) }}>
    <div class="flex items-start justify-between gap-3">
        <div class="min-w-0">
            <p class="text-sm font-semibold text-slate-500">{{ $metric['title'] }}</p>
            <p class="mt-3 text-2xl font-bold tracking-normal text-slate-950">{{ $metric['value'] }}</p>
        </div>
        <span class="flex size-10 shrink-0 items-center justify-center rounded-[var(--nc-radius-sm)] ring-1 {{ $tones }}">
            <x-ui.icon :name="$metric['icon']" size="20" />
        </span>
    </div>
    <p class="mt-3 text-xs font-bold text-[var(--nc-primary)]">{{ $metric['variation'] }}</p>
    <p class="mt-2 text-sm leading-6 text-slate-500">{{ $metric['description'] }}</p>
</article>
