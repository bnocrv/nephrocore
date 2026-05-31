@props(['type' => 'info', 'message'])

@php
    $styles = [
        'success' => ['icon' => 'check-circle', 'class' => 'border-emerald-200 bg-emerald-50 text-emerald-900'],
        'error' => ['icon' => 'alert-triangle', 'class' => 'border-red-200 bg-red-50 text-red-900'],
        'warning' => ['icon' => 'alert-triangle', 'class' => 'border-amber-200 bg-amber-50 text-amber-900'],
        'info' => ['icon' => 'bell', 'class' => 'border-sky-200 bg-sky-50 text-sky-900'],
    ][$type] ?? ['icon' => 'bell', 'class' => 'border-slate-200 bg-white text-slate-900'];
@endphp

<div class="nc-toast pointer-events-auto flex w-full max-w-sm items-start gap-3 rounded-[var(--nc-radius-md)] border p-4 shadow-xl {{ $styles['class'] }}" role="status">
    <x-ui.icon :name="$styles['icon']" size="18" class="mt-0.5" />
    <p class="min-w-0 flex-1 text-sm font-semibold leading-5">{{ $message }}</p>
    <button type="button" class="rounded p-1 opacity-70 hover:opacity-100" data-toast-close aria-label="Fechar">
        <x-ui.icon name="x" size="15" />
    </button>
</div>
