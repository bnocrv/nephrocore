<x-layouts.app title="Timeline Clínica" active="clinical" :breadcrumbs="[['label' => 'Pacientes', 'href' => route('clinical.patients.index')], ['label' => $patient->display_name, 'href' => route('clinical.patients.show', $patient)], ['label' => 'Timeline']]">
    <div class="space-y-6">
        <header class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Linha do tempo clínica avançada</p>
                <h1 class="mt-1 text-2xl font-semibold text-slate-950">{{ $patient->display_name }}</h1>
                <p class="mt-1 text-sm text-slate-500">{{ $patient->registration_number }} · {{ $patient->status_label ?? $patient->status }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <x-clinical.timeline-mode-switcher :mode="$mode" :patient="$patient" />
                @can('export', [\App\Modules\Clinical\Models\PatientTimelineEvent::class, $patient])
                    <x-ui.button :href="route('clinical.patients.timeline.export', array_merge([$patient], request()->query()))" variant="secondary" icon="download">Exportar</x-ui.button>
                @endcan
                @can('print', [\App\Modules\Clinical\Models\PatientTimelineEvent::class, $patient])
                    <x-ui.button :href="route('clinical.patients.timeline.print', array_merge([$patient], request()->query()))" variant="secondary" icon="file-text">Imprimir</x-ui.button>
                @endcan
                @can('create', [\App\Modules\Clinical\Models\PatientTimelineEvent::class, $patient])
                    <x-ui.button :href="route('clinical.patients.timeline.create', $patient)" icon="plus">Novo evento</x-ui.button>
                @endcan
            </div>
        </header>

        <x-clinical.timeline-filter-panel
            :patient="$patient"
            :filters="$filters"
            :categories="$categories"
            :types="$types"
            :severities="$severities"
            :visibilities="$visibilities"
            :filter-options="$filterOptions"
        />

        <div class="grid gap-6 xl:grid-cols-[1fr_320px]">
            <main class="space-y-6">
                @forelse($timelineCards as $group => $cards)
                    <section class="relative">
                        <div class="mb-3 flex items-center gap-3">
                            <span class="size-3 rounded-full bg-[var(--nc-primary)] ring-4 ring-blue-50"></span>
                            <h2 class="text-sm font-semibold uppercase text-slate-500">{{ $groupBy === 'day' && $group !== 'sem-data' ? \Illuminate\Support\Carbon::parse($group)->format('d/m/Y') : $group }}</h2>
                            <span class="h-px flex-1 bg-slate-200"></span>
                        </div>
                        <div class="space-y-4 border-l border-slate-200 pl-5">
                            @foreach($cards as $card)
                                <x-clinical.timeline-advanced-card :card="$card" :patient="$patient" />
                            @endforeach
                        </div>
                    </section>
                @empty
                    <x-clinical.timeline-empty-state />
                @endforelse

                {{ $events->links() }}
            </main>

            <x-clinical.timeline-insight-panel :insights="$insights" />
        </div>
    </div>
</x-layouts.app>
