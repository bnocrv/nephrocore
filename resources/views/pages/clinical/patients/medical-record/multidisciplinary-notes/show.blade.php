<x-layouts.app title="Evolução Multidisciplinar" active="clinical" :breadcrumbs="[['label' => 'Pacientes', 'href' => route('clinical.patients.index')], ['label' => $patient->display_name, 'href' => route('clinical.patients.show', $patient)], ['label' => 'Evoluções Multidisciplinares', 'href' => route('clinical.patients.medical-record.multidisciplinary-notes.index', $patient)], ['label' => $note->note_number ?: 'Nota']]">
    <div class="space-y-6">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h1 class="text-xl font-semibold text-slate-950">{{ $note->title ?: 'Evolução multidisciplinar' }}</h1>
                <p class="mt-1 text-sm text-slate-500">{{ $note->note_number }} · {{ $patient->display_name }} · {{ $note->created_at?->format('d/m/Y H:i') }}</p>
                <div class="mt-3 flex flex-wrap gap-2">
                    <x-clinical.multidisciplinary-discipline-badge :discipline="$note->discipline" />
                    <x-clinical.soap-note-status-badge :status="$note->status" />
                    <x-ui.badge variant="{{ $note->confidentiality_level === 'confidential' ? 'danger' : ($note->confidentiality_level === 'restricted' ? 'warning' : 'neutral') }}">{{ $note->display_confidentiality }}</x-ui.badge>
                    @if($note->is_important)<x-ui.badge variant="danger" dot>Importante</x-ui.badge>@endif
                    <x-clinical.multidisciplinary-follow-up-badge :note="$note" />
                </div>
            </div>
            <div class="flex flex-wrap gap-2">
                <x-ui.button variant="secondary" :href="route('clinical.patients.medical-record.multidisciplinary-notes.index', $patient)">Lista</x-ui.button>
                @can('update', $note)<x-ui.button variant="secondary" :href="route('clinical.patients.medical-record.multidisciplinary-notes.edit', [$patient, $note])" icon="pencil">Editar</x-ui.button>@endcan
                @can('correct', $note)<x-ui.button variant="secondary" :href="route('clinical.patients.medical-record.multidisciplinary-notes.correct', [$patient, $note])" icon="git-branch">Corrigir</x-ui.button>@endcan
            </div>
        </div>
        <div class="grid gap-4 lg:grid-cols-4">
            <x-clinical.patient-metric-card label="Autor" :value="$note->createdBy?->full_name ?? 'N/I'" icon="user-round" />
            <x-clinical.patient-metric-card label="Finalização" :value="$note->finalized_at?->format('d/m/Y H:i') ?? 'Rascunho'" icon="check-circle" />
            <x-clinical.patient-metric-card label="Entrada prontuário" :value="$note->medical_record_entry_id ? '#'.$note->medical_record_entry_id : 'Pendente'" icon="file-heart" />
            <x-clinical.patient-metric-card label="Disciplina" :value="$note->display_discipline" icon="users-round" />
        </div>
        <div class="grid gap-4 lg:grid-cols-2">
            <x-clinical.soap-section-card title="Resumo subjetivo" :content="$note->subjective_summary" icon="message-square-text" />
            <x-clinical.soap-section-card title="Achados objetivos" :content="$note->objective_findings" icon="activity" />
            <x-clinical.soap-section-card title="Avaliação" :content="$note->assessment" icon="stethoscope" />
            <x-clinical.soap-section-card title="Plano" :content="$note->plan" icon="clipboard-list" />
        </div>
        <div class="grid gap-4 lg:grid-cols-2">
            <x-ui.card title="Campos estruturados"><x-clinical.multidisciplinary-structured-data :note="$note" :summary-service="$summaryService" /></x-ui.card>
            <x-ui.card title="Correções"><x-clinical.multidisciplinary-correction-timeline :note="$note" /></x-ui.card>
        </div>
        <x-ui.card title="Notas profissionais"><p class="whitespace-pre-line text-sm leading-7 text-slate-700">{{ $note->professional_notes ?: 'Sem notas profissionais adicionais.' }}</p></x-ui.card>
        <div class="flex flex-wrap justify-end gap-3">
            @can('finalize', $note)<form method="POST" action="{{ route('clinical.patients.medical-record.multidisciplinary-notes.finalize', [$patient, $note]) }}">@csrf @method('PATCH')<x-ui.button icon="check">Finalizar nota</x-ui.button></form>@endcan
            @can('cancel', $note)
                <form method="POST" action="{{ route('clinical.patients.medical-record.multidisciplinary-notes.cancel', [$patient, $note]) }}" class="flex gap-2">@csrf @method('PATCH')
                    <input name="reason" required placeholder="Justificativa do cancelamento" class="min-w-72 rounded-[var(--nc-radius-sm)] border border-[var(--nc-border)] px-3 py-2 text-sm">
                    <x-ui.button variant="danger" icon="x">Cancelar</x-ui.button>
                </form>
            @endcan
        </div>
    </div>
</x-layouts.app>
