<x-layouts.app title="Comorbidades" active="clinical" :breadcrumbs="[['label' => 'Pacientes', 'href' => route('clinical.patients.index')], ['label' => $patient->display_name, 'href' => route('clinical.patients.show', $patient)], ['label' => 'Comorbidades']]">
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div><h1 class="text-xl font-semibold text-slate-950">Comorbidades e Condições Clínicas</h1><p class="mt-1 text-sm text-slate-500">{{ $patient->display_name }} · {{ $patient->registration_number }}</p></div>
            @can('create', [\App\Modules\Clinical\Models\PatientClinicalCondition::class, $patient])<x-ui.button :href="route('clinical.patients.conditions.create', $patient)" icon="plus">Nova condição</x-ui.button>@endcan
        </div>
        <div class="grid gap-3 sm:grid-cols-4">
            <x-clinical.patient-metric-card label="Ativas" :value="$metrics['active']" icon="activity" />
            <x-clinical.patient-metric-card label="Crônicas" :value="$metrics['chronic']" icon="stethoscope" />
            <x-clinical.patient-metric-card label="Alertas" :value="$metrics['alerts']" icon="bell" />
            <x-clinical.patient-metric-card label="Isolamento" :value="$metrics['isolation']" icon="shield-alert" />
        </div>
        <x-ui.card>
            <form method="GET" class="grid gap-3 lg:grid-cols-[1fr_200px_180px_180px_auto]">
                <input name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Buscar nome ou CID-10" class="rounded-[var(--nc-radius-sm)] border border-[var(--nc-border)] px-3 py-2 text-sm">
                <select name="condition_type" class="rounded-[var(--nc-radius-sm)] border border-[var(--nc-border)] px-3 py-2 text-sm"><option value="">Tipo</option>@foreach($types as $type)<option value="{{ $type->value }}" @selected(($filters['condition_type'] ?? '') === $type->value)>{{ $type->label() }}</option>@endforeach</select>
                <select name="status" class="rounded-[var(--nc-radius-sm)] border border-[var(--nc-border)] px-3 py-2 text-sm"><option value="">Status</option>@foreach($statuses as $status)<option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>{{ $status->label() }}</option>@endforeach</select>
                <select name="severity" class="rounded-[var(--nc-radius-sm)] border border-[var(--nc-border)] px-3 py-2 text-sm"><option value="">Gravidade</option>@foreach($severities as $severity)<option value="{{ $severity->value }}" @selected(($filters['severity'] ?? '') === $severity->value)>{{ $severity->label() }}</option>@endforeach</select>
                <x-ui.button icon="search">Filtrar</x-ui.button>
            </form>
        </x-ui.card>
        <x-ui.card padding="p-0">
            <div class="overflow-x-auto"><table class="min-w-full divide-y divide-slate-200">
                <thead class="bg-slate-50"><tr><th class="px-5 py-3 text-left text-xs font-semibold uppercase text-slate-500">Condição</th><th class="px-5 py-3 text-left text-xs font-semibold uppercase text-slate-500">Status</th><th class="px-5 py-3 text-left text-xs font-semibold uppercase text-slate-500">Alertas</th><th class="px-5 py-3 text-right text-xs font-semibold uppercase text-slate-500">Ações</th></tr></thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                @forelse($conditions as $condition)
                    <tr><td class="px-5 py-4"><p class="text-sm font-semibold text-slate-950">{{ $condition->display_name }}</p><p class="mt-1 text-xs text-slate-500">{{ $condition->typeLabel() }} @if($condition->cid10_code) · CID {{ $condition->cid10_code }} @endif</p></td>
                    <td class="px-5 py-4"><x-clinical.condition-severity-badge :severity="$condition->severity" :status="$condition->status" /><p class="mt-2 text-xs text-slate-500">{{ $condition->human_status }}</p></td>
                    <td class="px-5 py-4"><div class="flex flex-wrap gap-2">@if($condition->is_chronic)<x-clinical.risk-factor-badge label="Crônica" />@endif @if($condition->requires_alert)<x-clinical.risk-factor-badge severity="high" label="Alerta" />@endif @if($condition->requires_isolation)<x-clinical.risk-factor-badge severity="critical" label="Isolamento" />@endif</div></td>
                    <td class="px-5 py-4 text-right"><div class="inline-flex gap-2"><x-ui.button size="sm" variant="secondary" :href="route('clinical.patients.conditions.show', [$patient, $condition])">Abrir</x-ui.button>@can('update', $condition)<x-ui.button size="sm" variant="secondary" :href="route('clinical.patients.conditions.edit', [$patient, $condition])">Editar</x-ui.button>@endcan</div></td></tr>
                @empty
                    <tr><td colspan="4" class="px-5 py-10"><x-ui.empty-state icon="stethoscope" title="Sem condições estruturadas" description="Registre comorbidades, condições crônicas, restrições e alertas assistenciais permanentes." /></td></tr>
                @endforelse
                </tbody>
            </table></div><div class="border-t border-slate-100 px-5 py-4">{{ $conditions->links() }}</div>
        </x-ui.card>
    </div>
</x-layouts.app>
