<x-layouts.app title="BPAs SUS" active="sus">
    <div class="nc-page-stack">
        <x-ui.page-intro
            icon="files"
            title="BPAs SUS"
            description="Consulte BPAs consolidados e acompanhe o status de cada remessa."
        />

        <div class="grid gap-3">
            @forelse ($bpas as $bpa)
                <a href="{{ route('sus.bpas.show', $bpa) }}" class="flex flex-col gap-2 rounded-[var(--nc-radius-md)] border border-slate-200 bg-white p-4 text-sm sm:flex-row sm:items-center sm:justify-between">
                    <span class="font-semibold text-slate-950">{{ $bpa->bpa_number }}</span>
                    <span class="text-xs font-semibold text-slate-500">{{ $bpa->status->label() }}</span>
                </a>
            @empty
                <x-ui.empty-state title="Nenhum BPA encontrado" description="BPAs gerados para a produção SUS aparecerão nesta lista." icon="files" />
            @endforelse
        </div>

        {{ $bpas->links() }}
    </div>
</x-layouts.app>
