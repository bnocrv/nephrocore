@props(['status'])

@php
    $variant = [
        'success' => 'success',
        'danger' => 'danger',
        'info' => 'info',
        'neutral' => 'neutral',
    ][$status['status'] ?? 'neutral'] ?? 'neutral';
@endphp

<div {{ $attributes->merge(['class' => 'rounded-[var(--nc-radius-sm)] border border-slate-200 bg-white p-4']) }}>
    <div class="flex items-start justify-between gap-3">
        <span class="flex size-10 items-center justify-center rounded-[var(--nc-radius-sm)] bg-slate-50 text-slate-700 ring-1 ring-slate-100">
            <x-ui.icon :name="$status['icon']" size="18" />
        </span>
        <x-ui.badge :variant="$variant" dot>{{ $status['value'] }}</x-ui.badge>
    </div>
    <p class="mt-4 text-sm font-bold text-slate-950">{{ $status['label'] }}</p>
    <p class="mt-1 text-sm leading-6 text-slate-500">{{ $status['detail'] }}</p>
</div>
