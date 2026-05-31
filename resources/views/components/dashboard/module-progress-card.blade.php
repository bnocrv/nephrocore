@props(['module'])

@php
    $statusVariant = [
        'Ativo' => 'success',
        'Preparado' => 'info',
        'Em implantação' => 'warning',
    ][$module['status']] ?? 'neutral';
@endphp

<article {{ $attributes->merge(['class' => 'nc-card nc-transition p-5 hover:-translate-y-0.5 hover:shadow-[var(--nc-shadow-sm)]']) }}>
    <div class="flex items-start justify-between gap-4">
        <span class="flex size-11 items-center justify-center rounded-[var(--nc-radius-md)] bg-teal-50 text-teal-700 ring-1 ring-teal-100">
            <x-ui.icon :name="$module['icon']" size="21" />
        </span>
        <x-ui.badge :variant="$statusVariant">{{ $module['status'] }}</x-ui.badge>
    </div>
    <h3 class="mt-5 text-base font-bold text-slate-950">{{ $module['title'] }}</h3>
    <p class="mt-2 text-sm leading-6 text-slate-500">{{ $module['description'] }}</p>
    <div class="mt-5">
        <div class="mb-2 flex items-center justify-between text-xs font-semibold text-slate-500">
            <span>Implantação</span>
            <span>{{ $module['progress'] }}%</span>
        </div>
        <div class="h-2 overflow-hidden rounded-full bg-slate-100">
            <div class="h-full rounded-full bg-[var(--nc-primary)]" style="width: {{ $module['progress'] }}%"></div>
        </div>
    </div>
    <div class="mt-4 flex items-center justify-between gap-3">
        <span class="text-xs font-semibold text-slate-500">{{ $module['required'] }}</span>
        <a href="{{ $module['href'] }}" class="text-xs font-bold text-teal-700 hover:text-teal-900">Abrir</a>
    </div>
</article>
