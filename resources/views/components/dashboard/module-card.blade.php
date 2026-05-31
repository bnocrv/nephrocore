@props(['title', 'description', 'icon' => 'layers', 'status' => 'Planejado', 'tone' => 'primary'])

@php
    $tones = [
        'primary' => 'bg-teal-50 text-teal-700 ring-teal-100',
        'blue' => 'bg-blue-50 text-blue-700 ring-blue-100',
        'amber' => 'bg-amber-50 text-amber-700 ring-amber-100',
        'emerald' => 'bg-emerald-50 text-emerald-700 ring-emerald-100',
        'slate' => 'bg-slate-100 text-slate-700 ring-slate-200',
    ][$tone] ?? 'bg-teal-50 text-teal-700 ring-teal-100';
@endphp

<article {{ $attributes->merge(['class' => 'nc-card nc-transition group p-5 hover:-translate-y-0.5 hover:shadow-[var(--nc-shadow-sm)]']) }}>
    <div class="flex items-start justify-between gap-4">
        <span class="flex size-11 items-center justify-center rounded-[var(--nc-radius-md)] ring-1 {{ $tones }}">
            <x-ui.icon :name="$icon" size="21" />
        </span>
        <x-ui.badge variant="neutral">{{ $status }}</x-ui.badge>
    </div>
    <h3 class="mt-5 text-base font-bold text-slate-950">{{ $title }}</h3>
    <p class="mt-2 text-sm leading-6 text-slate-500">{{ $description }}</p>
</article>
