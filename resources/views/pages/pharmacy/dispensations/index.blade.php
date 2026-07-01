<x-layouts.app title="Dispensações" active="pharmacy">
    <div class="space-y-5">
        <x-ui.page-intro eyebrow="Farmácia clínica" title="Dispensações" description="Acompanhe separação, dispensação e entrega de medicamentos por paciente." icon="pill">
            <x-ui.button :href="route('pharmacy.dispensations.create')" icon="plus">Nova dispensação</x-ui.button>
        </x-ui.page-intro>

        <x-ui.card padding="p-0">
            <div class="divide-y divide-slate-100">
                @forelse($dispensations as $d)
                    <a href="{{ route('pharmacy.dispensations.show', $d) }}" class="group block p-4 nc-transition hover:bg-blue-50/40 sm:p-5">
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                            <div class="min-w-0">
                                <p class="text-sm font-bold text-slate-950 group-hover:text-[var(--nc-primary)]">{{ $d->dispensation_number }}</p>
                                <p class="mt-1 text-sm text-slate-600">{{ $d->patient?->display_name ?? 'Paciente não informado' }}</p>
                            </div>
                            <x-pharmacy.dispensation-status-badge :status="$d->status" />
                        </div>
                    </a>
                @empty
                    <x-ui.empty-state icon="pill" title="Nenhuma dispensação" description="As dispensações cadastradas aparecerão nesta lista." />
                @endforelse
            </div>
        </x-ui.card>

        {{ $dispensations->links() }}
    </div>
</x-layouts.app>
