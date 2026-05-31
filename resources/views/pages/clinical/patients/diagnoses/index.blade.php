<x-layouts.app title="Diagnósticos" active="clinical" :breadcrumbs="[['label' => 'Pacientes', 'href' => route('clinical.patients.index')], ['label' => $patient->display_name, 'href' => route('clinical.patients.show', $patient)], ['label' => 'Diagnósticos']]">
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div><h1 class="text-xl font-semibold text-slate-950">Diagnósticos CID e CIAP</h1><p class="mt-1 text-sm text-slate-500">{{ $patient->display_name }} · {{ $patient->registration_number }}</p></div>
            @can('create', [\App\Modules\Clinical\Models\PatientDiagnosis::class, $patient])<x-ui.button :href="route('clinical.patients.diagnoses.create', $patient)" icon="plus">Novo diagnóstico</x-ui.button>@endcan
        </div>
        <x-clinical.diagnosis-summary-panel :summary="$summary" />
        <x-ui.card>
            <form method="GET" class="grid gap-3 lg:grid-cols-[1fr_160px_160px_160px_160px_auto]">
                <input name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Buscar diagnóstico, código ou descrição" class="rounded-[var(--nc-radius-sm)] border border-[var(--nc-border)] px-3 py-2 text-sm">
                <select name="status" class="rounded-[var(--nc-radius-sm)] border border-[var(--nc-border)] px-3 py-2 text-sm"><option value="">Status</option>@foreach($statuses as $status)<option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>{{ $status->label() }}</option>@endforeach</select>
                <select name="diagnosis_type" class="rounded-[var(--nc-radius-sm)] border border-[var(--nc-border)] px-3 py-2 text-sm"><option value="">Tipo</option>@foreach($types as $type)<option value="{{ $type->value }}" @selected(($filters['diagnosis_type'] ?? '') === $type->value)>{{ $type->label() }}</option>@endforeach</select>
                <select name="severity" class="rounded-[var(--nc-radius-sm)] border border-[var(--nc-border)] px-3 py-2 text-sm"><option value="">Gravidade</option>@foreach($severities as $severity)<option value="{{ $severity->value }}" @selected(($filters['severity'] ?? '') === $severity->value)>{{ $severity->label() }}</option>@endforeach</select>
                <select name="code_system" class="rounded-[var(--nc-radius-sm)] border border-[var(--nc-border)] px-3 py-2 text-sm"><option value="">Sistema</option>@foreach($systems as $system)<option value="{{ $system->value }}" @selected(($filters['code_system'] ?? '') === $system->value)>{{ $system->label() }}</option>@endforeach</select>
                <x-ui.button icon="search">Filtrar</x-ui.button>
            </form>
        </x-ui.card>
        <x-ui.card padding="p-0">
            <div class="overflow-x-auto"><table class="min-w-full divide-y divide-slate-200"><thead class="bg-slate-50"><tr><th class="px-5 py-3 text-left text-xs font-semibold uppercase text-slate-500">Diagnóstico</th><th class="px-5 py-3 text-left text-xs font-semibold uppercase text-slate-500">Classificação</th><th class="px-5 py-3 text-left text-xs font-semibold uppercase text-slate-500">Status</th><th class="px-5 py-3 text-right text-xs font-semibold uppercase text-slate-500">Ações</th></tr></thead>
                <tbody class="divide-y divide-slate-100 bg-white">@forelse($diagnoses as $diagnosis)
                    <tr><td class="px-5 py-4"><p class="text-sm font-semibold text-slate-950">{{ $diagnosis->diagnosis_name }}</p><p class="mt-1 text-xs text-slate-500">{{ $diagnosis->display_code }} @if($diagnosis->is_primary) · Principal @endif @if($diagnosis->is_main_nephrology_diagnosis) · Nefrológico @endif</p></td>
                    <td class="px-5 py-4"><div class="flex flex-wrap gap-2"><x-clinical.diagnosis-type-badge :type="$diagnosis->diagnosis_type" /><x-clinical.diagnosis-severity-badge :severity="$diagnosis->severity" /></div></td>
                    <td class="px-5 py-4"><x-clinical.diagnosis-status-badge :status="$diagnosis->status" /><p class="mt-2 text-xs text-slate-500">{{ $diagnosis->diagnosed_at?->format('d/m/Y') ?: 'Sem data' }}</p></td>
                    <td class="px-5 py-4 text-right"><div class="inline-flex gap-2"><x-ui.button size="sm" variant="secondary" :href="route('clinical.patients.diagnoses.show', [$patient, $diagnosis])">Abrir</x-ui.button>@can('update', $diagnosis)<x-ui.button size="sm" variant="secondary" :href="route('clinical.patients.diagnoses.edit', [$patient, $diagnosis])">Editar</x-ui.button>@endcan</div></td></tr>
                @empty<tr><td colspan="4" class="px-5 py-10"><x-ui.empty-state icon="stethoscope" title="Sem diagnósticos estruturados" description="Registre CID, CIAP, hipóteses e diagnósticos confirmados do paciente." /></td></tr>@endforelse</tbody>
            </table></div><div class="border-t border-slate-100 px-5 py-4">{{ $diagnoses->links() }}</div>
        </x-ui.card>
    </div>
</x-layouts.app>
