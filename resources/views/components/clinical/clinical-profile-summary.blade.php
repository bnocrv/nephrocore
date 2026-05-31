@props(['patient', 'summary'])
<x-ui.card title="Perfil Clínico" subtitle="Comorbidades, alergias, riscos e alertas permanentes do paciente.">
    <x-clinical.clinical-alert-banner :alerts="$summary['alerts']" />
    <div class="mt-4 grid gap-3 sm:grid-cols-5">
        <x-clinical.patient-metric-card label="Condições" :value="$summary['metrics']['conditions'] ?? 0" icon="stethoscope" />
        <x-clinical.patient-metric-card label="Crônicas" :value="$summary['metrics']['chronic'] ?? 0" icon="activity" />
        <x-clinical.patient-metric-card label="Alergias" :value="$summary['metrics']['allergies'] ?? 0" icon="alert-triangle" />
        <x-clinical.patient-metric-card label="Riscos" :value="$summary['metrics']['risks'] ?? 0" icon="shield-alert" />
        <x-clinical.patient-metric-card label="Alertas" :value="$summary['metrics']['alerts'] ?? 0" icon="bell" />
    </div>
    <div class="mt-4 flex flex-wrap gap-2">
        @foreach($summary['badges'] as $badge)
            <span class="rounded-[var(--nc-radius-sm)] border border-slate-200 bg-slate-50 px-2 py-1 text-xs font-semibold text-slate-700">{{ $badge['label'] }}</span>
        @endforeach
    </div>
    <div class="mt-5 grid gap-4 lg:grid-cols-3">
        <div>
            <h3 class="text-sm font-semibold text-slate-950">Comorbidades</h3>
            <div class="mt-2 space-y-2">
                @forelse($summary['conditions']->take(4) as $condition)
                    <a href="{{ route('clinical.patients.conditions.show', [$patient, $condition]) }}" class="block rounded-[var(--nc-radius-sm)] border border-slate-200 p-3">
                        <span class="text-sm font-semibold text-slate-900">{{ $condition->display_name }}</span>
                        <span class="block text-xs text-slate-500">{{ $condition->typeLabel() }} · {{ $condition->human_status }}</span>
                    </a>
                @empty
                    <p class="text-sm text-slate-500">Sem condições ativas estruturadas.</p>
                @endforelse
            </div>
        </div>
        <div>
            <h3 class="text-sm font-semibold text-slate-950">Alergias</h3>
            <div class="mt-2 space-y-2">
                @forelse($summary['allergies']->take(4) as $allergy)
                    <x-clinical.allergy-alert-card :allergy="$allergy" />
                @empty
                    <p class="text-sm text-slate-500">Sem alergias ativas estruturadas.</p>
                @endforelse
            </div>
        </div>
        <div>
            <h3 class="text-sm font-semibold text-slate-950">Fatores de risco</h3>
            <div class="mt-2 space-y-2">
                @forelse($summary['risks']->take(4) as $risk)
                    <a href="{{ route('clinical.patients.risk-factors.show', [$patient, $risk]) }}" class="block rounded-[var(--nc-radius-sm)] border border-slate-200 p-3">
                        <span class="text-sm font-semibold text-slate-900">{{ $risk->display_name }}</span>
                        <span class="block text-xs text-slate-500">{{ $risk->typeLabel() }} · {{ $risk->human_severity }}</span>
                    </a>
                @empty
                    <p class="text-sm text-slate-500">Sem riscos ativos estruturados.</p>
                @endforelse
            </div>
        </div>
    </div>
    <div class="mt-4 flex flex-wrap gap-3">
        <x-ui.button :href="route('clinical.patients.conditions.index', $patient)" variant="secondary" icon="stethoscope">Comorbidades</x-ui.button>
        <x-ui.button :href="route('clinical.patients.allergies.index', $patient)" variant="secondary" icon="alert-triangle">Alergias</x-ui.button>
        <x-ui.button :href="route('clinical.patients.risk-factors.index', $patient)" variant="secondary" icon="shield-alert">Riscos</x-ui.button>
    </div>
</x-ui.card>
