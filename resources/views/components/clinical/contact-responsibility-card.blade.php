@props(['title', 'contact' => null, 'icon' => 'user-round'])
<div class="rounded-[var(--nc-radius-md)] border border-[var(--nc-border)] bg-white p-4">
    <div class="flex items-start gap-3">
        <span class="flex size-10 items-center justify-center rounded-[var(--nc-radius-sm)] bg-slate-50 text-slate-700 ring-1 ring-slate-100">
            <x-ui.icon :name="$icon" size="18" />
        </span>
        <div class="min-w-0">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ $title }}</p>
            @if($contact)
                <p class="mt-1 truncate text-sm font-semibold text-slate-950">{{ $contact->display_name }}</p>
                <p class="mt-1 text-xs text-slate-500">{{ $contact->formatted_phone ?: 'Sem telefone' }}</p>
            @else
                <p class="mt-1 text-sm font-semibold text-slate-400">Não definido</p>
            @endif
        </div>
    </div>
</div>
