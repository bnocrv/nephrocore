@props(['alert'])

@php
    $variant = [
        'success' => 'success',
        'warning' => 'warning',
        'info' => 'info',
        'danger' => 'danger',
    ][$alert['severity'] ?? 'info'] ?? 'info';
@endphp

<div {{ $attributes->merge(['class' => 'flex gap-3 rounded-[var(--nc-radius-sm)] border border-slate-200 bg-white p-4']) }}>
    <span class="flex size-10 items-center justify-center rounded-[var(--nc-radius-sm)] bg-slate-50 text-slate-700 ring-1 ring-slate-100">
        <x-ui.icon :name="$alert['icon']" size="18" />
    </span>
    <div class="min-w-0 flex-1">
        <div class="flex flex-wrap items-center gap-2">
            <x-ui.badge :variant="$variant">{{ str($alert['category'])->title() }}</x-ui.badge>
            <span class="text-xs font-semibold text-slate-400">{{ $alert['time'] }}</span>
        </div>
        <p class="mt-2 font-bold text-slate-950">{{ $alert['title'] }}</p>
        <p class="mt-1 text-sm leading-6 text-slate-500">{{ $alert['description'] }}</p>
        <p class="mt-2 text-xs font-semibold text-blue-700">{{ $alert['action'] }}</p>
    </div>
</div>
