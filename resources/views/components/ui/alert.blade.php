@props(['type' => 'info', 'title' => null])

@php
    $styles = [
        'success' => ['border-emerald-200 bg-emerald-50 text-emerald-800', 'check-circle'],
        'error' => ['border-red-200 bg-red-50 text-red-800', 'alert-triangle'],
        'warning' => ['border-amber-200 bg-amber-50 text-amber-800', 'alert-triangle'],
        'info' => ['border-sky-200 bg-sky-50 text-sky-800', 'activity'],
    ][$type] ?? ['border-sky-200 bg-sky-50 text-sky-800', 'activity'];
@endphp

<div {{ $attributes->merge(['class' => "flex gap-3 rounded-[var(--nc-radius-md)] border px-4 py-3 text-sm {$styles[0]}"]) }}>
    <x-ui.icon :name="$styles[1]" size="18" class="mt-0.5" />
    <div>
        @if ($title)<p class="font-semibold">{{ $title }}</p>@endif
        <div class="{{ $title ? 'mt-1' : '' }}">{{ $slot }}</div>
    </div>
</div>
