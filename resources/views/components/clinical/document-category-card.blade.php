@props(['category', 'count' => null])
<div class="rounded-[var(--nc-radius-sm)] border border-[var(--nc-border)] bg-white p-4 shadow-sm">
    <div class="flex items-start justify-between gap-3">
        <div>
            <p class="text-sm font-semibold text-slate-950">{{ $category->name }}</p>
            <p class="mt-1 line-clamp-2 text-xs leading-5 text-slate-500">{{ $category->description ?: 'Categoria documental clínica.' }}</p>
        </div>
        <span class="rounded-full bg-slate-100 px-2 py-1 text-xs font-semibold text-slate-700">{{ $count ?? $category->documents_count ?? 0 }}</span>
    </div>
    <div class="mt-3 flex flex-wrap gap-2 text-[11px] font-semibold">
        @if($category->is_required)<span class="rounded-full bg-red-50 px-2 py-1 text-red-700">Obrigatório</span>@endif
        @if($category->requires_expiration_date)<span class="rounded-full bg-amber-50 px-2 py-1 text-amber-700">Validade</span>@endif
        @if($category->requires_approval)<span class="rounded-full bg-blue-50 px-2 py-1 text-blue-700">Aprovação</span>@endif
    </div>
</div>
