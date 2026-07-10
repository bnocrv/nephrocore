<x-layouts.app title="Glosas SUS" active="sus">
    <div class="nc-page-stack">
        <x-ui.page-intro
            icon="alert-triangle"
            title="Glosas SUS"
            description="Monitore pendências de produção e resolva glosas com rastreabilidade."
        />

        <div class="grid gap-3">
            @forelse ($glosses as $gloss)
                <a href="{{ route('sus.glosses.show', $gloss) }}" class="flex flex-col gap-3 rounded-[var(--nc-radius-md)] border border-slate-200 bg-white p-4 text-sm sm:flex-row sm:items-center sm:justify-between">
                    <span>
                        <span class="block font-semibold text-slate-950">{{ $gloss->gloss_type->label() }}</span>
                        <span class="mt-1 block text-slate-500">{{ $gloss->reason }}</span>
                    </span>
                    <x-sus.gloss-severity-badge :severity="$gloss->severity" />
                </a>
            @empty
                <x-ui.empty-state title="Sem glosas registradas" description="Quando houver pendências de produção SUS, elas aparecerão aqui." icon="check-circle" />
            @endforelse
        </div>

        {{ $glosses->links() }}
    </div>
</x-layouts.app>
