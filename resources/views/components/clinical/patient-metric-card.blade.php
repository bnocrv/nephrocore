@props(['label', 'value', 'icon' => 'users', 'tone' => 'slate'])

<div class="rounded-[var(--nc-radius-md)] border border-slate-200 bg-white p-4 shadow-sm">
    <div class="flex items-center justify-between gap-3">
        <div>
            <p class="text-sm font-semibold text-slate-500">{{ $label }}</p>
            <p class="mt-1 text-2xl font-bold text-slate-950">{{ $value }}</p>
        </div>
        <span class="flex size-10 items-center justify-center rounded-[var(--nc-radius-sm)] bg-slate-50 text-slate-700 ring-1 ring-slate-100">
            <x-ui.icon :name="$icon" size="18" />
        </span>
    </div>
</div>
