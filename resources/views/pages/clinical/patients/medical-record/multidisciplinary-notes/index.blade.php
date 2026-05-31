<x-layouts.app title="Evoluções Multidisciplinares" active="clinical" :breadcrumbs="[['label' => 'Pacientes', 'href' => route('clinical.patients.index')], ['label' => $patient->display_name, 'href' => route('clinical.patients.show', $patient)], ['label' => 'Evoluções Multidisciplinares']]">
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div><h1 class="text-xl font-semibold text-slate-950">Evoluções Multidisciplinares</h1><p class="mt-1 text-sm text-slate-500">{{ $patient->display_name }} · equipe assistencial</p></div>
            @can('create', [\App\Modules\Clinical\Models\MultidisciplinaryNote::class, $patient])<x-ui.button :href="route('clinical.patients.medical-record.multidisciplinary-notes.create', $patient)" icon="plus">Nova evolução</x-ui.button>@endcan
        </div>
        <x-clinical.clinical-profile-summary :patient="$patient" :summary="$clinicalProfile" />
        <div class="grid gap-3 sm:grid-cols-4">
            <x-clinical.patient-metric-card label="Rascunhos" :value="$metrics['drafts']" icon="file-pen" />
            <x-clinical.patient-metric-card label="Finalizadas" :value="$metrics['finalized']" icon="check-circle" />
            <x-clinical.patient-metric-card label="Follow-up" :value="$metrics['follow_up']" icon="calendar-clock" />
            <x-clinical.patient-metric-card label="Importantes" :value="$metrics['important']" icon="shield-alert" />
        </div>
        <x-ui.card>
            <form method="GET" class="grid gap-3 xl:grid-cols-[1fr_180px_150px_180px_130px_130px_auto]">
                <input name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Buscar avaliação, plano ou notas" class="rounded-[var(--nc-radius-sm)] border border-[var(--nc-border)] px-3 py-2 text-sm">
                <select name="discipline" class="rounded-[var(--nc-radius-sm)] border border-[var(--nc-border)] px-3 py-2 text-sm"><option value="">Disciplina</option>@foreach($disciplines as $discipline)<option value="{{ $discipline->value }}" @selected(($filters['discipline'] ?? '') === $discipline->value)>{{ $discipline->label() }}</option>@endforeach</select>
                <select name="status" class="rounded-[var(--nc-radius-sm)] border border-[var(--nc-border)] px-3 py-2 text-sm"><option value="">Status</option>@foreach($statuses as $status)<option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>{{ $status->label() }}</option>@endforeach</select>
                <select name="confidentiality_level" class="rounded-[var(--nc-radius-sm)] border border-[var(--nc-border)] px-3 py-2 text-sm"><option value="">Confidencialidade</option>@foreach($confidentialities as $level)<option value="{{ $level->value }}" @selected(($filters['confidentiality_level'] ?? '') === $level->value)>{{ $level->label() }}</option>@endforeach</select>
                <input type="date" name="from" value="{{ $filters['from'] ?? '' }}" class="rounded-[var(--nc-radius-sm)] border border-[var(--nc-border)] px-3 py-2 text-sm">
                <input type="date" name="to" value="{{ $filters['to'] ?? '' }}" class="rounded-[var(--nc-radius-sm)] border border-[var(--nc-border)] px-3 py-2 text-sm">
                <x-ui.button icon="search">Filtrar</x-ui.button>
                <label class="inline-flex items-center gap-2 text-sm text-slate-600"><input type="checkbox" name="important" value="1" @checked($filters['important'] ?? false)> Importante</label>
                <label class="inline-flex items-center gap-2 text-sm text-slate-600"><input type="checkbox" name="follow_up" value="1" @checked($filters['follow_up'] ?? false)> Follow-up</label>
            </form>
        </x-ui.card>
        <div class="grid gap-4">
            @forelse($notes as $item)<x-clinical.multidisciplinary-note-card :note="$item" :patient="$patient" />@empty
                <x-ui.card><x-ui.empty-state icon="users-round" title="Sem evoluções multidisciplinares" description="Registre evoluções assistenciais por disciplina, com finalização e correção auditáveis." /></x-ui.card>
            @endforelse
        </div>
        {{ $notes->links() }}
    </div>
</x-layouts.app>
