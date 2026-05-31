@props(['label', 'value' => '0', 'hint' => null, 'icon' => 'activity', 'trend' => null, 'tone' => 'primary'])

@php
    $tones = [
        'primary' => 'bg-teal-50 text-teal-700',
        'blue' => 'bg-blue-50 text-blue-700',
        'amber' => 'bg-amber-50 text-amber-700',
        'red' => 'bg-red-50 text-red-700',
        'emerald' => 'bg-emerald-50 text-emerald-700',
        'slate' => 'bg-slate-100 text-slate-700',
    ][$tone] ?? 'bg-teal-50 text-teal-700';
@endphp

<article {{ $attributes->merge(['class' => 'nc-card p-5']) }}>
    <div class="flex items-start justify-between gap-3">
        <p class="text-sm font-semibold text-slate-500">{{ $label }}</p>
        <span class="flex size-10 items-center justify-center rounded-[var(--nc-radius-sm)] {{ $tones }}">
            <x-ui.icon :name="$icon" size="19" />
        </span>
    </div>
    <p class="mt-4 text-3xl font-bold tracking-normal text-slate-950">{{ $value }}</p>
    @if ($hint)<p class="mt-1 text-sm text-slate-500">{{ $hint }}</p>@endif
    @if ($trend)<p class="mt-3 text-xs font-semibold text-teal-700">{{ $trend }}</p>@endif
</article>
