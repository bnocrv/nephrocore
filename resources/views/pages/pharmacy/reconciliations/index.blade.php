<x-layouts.app title="Conciliações medicamentosas" active="pharmacy">
    <x-slot:actions>
        <x-ui.button :href="route('pharmacy.reconciliations.create')" icon="plus">Nova conciliação</x-ui.button>
    </x-slot:actions>

    <div class="nc-page-stack">
        <x-ui.page-intro
            icon="clipboard-list"
            title="Conciliações medicamentosas"
            description="Acompanhe reconciliações por paciente e status assistencial."
        />

        <div class="grid gap-3">
            @forelse ($reconciliations as $reconciliation)
                <a href="{{ route('pharmacy.reconciliations.show', $reconciliation) }}" class="flex flex-col gap-2 rounded-[var(--nc-radius-md)] border border-slate-200 bg-white p-4 sm:flex-row sm:items-center sm:justify-between">
                    <span class="font-semibold text-slate-950">{{ $reconciliation->patient?->display_name }}</span>
                    <span class="text-xs font-semibold text-slate-500">{{ $reconciliation->status?->label() }}</span>
                </a>
            @empty
                <x-ui.empty-state title="Sem conciliações" description="Crie conciliações medicamentosas para revisar histórico e terapia atual." icon="clipboard-list" />
            @endforelse
        </div>

        {{ $reconciliations->links() }}
    </div>
</x-layouts.app>
