@props(['protocol'])
<x-ui.card>
    <div class="flex items-start justify-between gap-3">
        <div>
            <h3 class="text-sm font-semibold text-slate-950">{{ $protocol->name }}</h3>
            <p class="mt-1 text-xs text-slate-500">{{ $protocol->code }} · v{{ $protocol->version }}</p>
        </div>
        <x-clinical-protocols.clinical-priority-badge :priority="$protocol->priority"/>
    </div>
    <p class="mt-3 text-sm text-slate-600">{{ $protocol->description }}</p>
    <div class="mt-4 flex flex-wrap gap-2">
        <x-clinical-protocols.clinical-protocol-badge :category="$protocol->category"/>
        <span class="rounded-full bg-slate-100 px-2 py-1 text-xs font-semibold text-slate-700">{{ $protocol->rules_count ?? $protocol->rules()->count() }} regras</span>
    </div>
</x-ui.card>
