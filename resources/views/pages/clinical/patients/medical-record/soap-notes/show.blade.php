<x-layouts.app title="Evolução SOAP" active="clinical" :breadcrumbs="[['label' => 'Pacientes', 'href' => route('clinical.patients.index')], ['label' => $patient->display_name, 'href' => route('clinical.patients.show', $patient)], ['label' => 'Evoluções SOAP', 'href' => route('clinical.patients.medical-record.soap-notes.index', $patient)], ['label' => $soapNote->note_number ?: 'SOAP']]">
    <div class="space-y-6">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h1 class="text-xl font-semibold text-slate-950">{{ $soapNote->title ?: 'Evolução médica SOAP' }}</h1>
                <p class="mt-1 text-sm text-slate-500">{{ $soapNote->note_number }} · {{ $patient->display_name }} · {{ $soapNote->created_at?->format('d/m/Y H:i') }}</p>
                <div class="mt-3 flex flex-wrap gap-2">
                    <x-clinical.soap-note-status-badge :status="$soapNote->status" />
                    <x-ui.badge variant="{{ $soapNote->confidentiality_level === 'confidential' ? 'danger' : ($soapNote->confidentiality_level === 'restricted' ? 'warning' : 'neutral') }}">{{ $soapNote->display_confidentiality }}</x-ui.badge>
                    @if($soapNote->is_important)<x-ui.badge variant="danger" dot>Importante</x-ui.badge>@endif
                    @if($soapNote->has_critical_alert)<x-ui.badge variant="danger" dot>{{ $soapNote->critical_alert_reason ?: 'Alerta crítico' }}</x-ui.badge>@endif
                    <x-clinical.soap-follow-up-badge :note="$soapNote" />
                </div>
            </div>
            <div class="flex flex-wrap gap-2">
                <x-ui.button variant="secondary" :href="route('clinical.patients.medical-record.soap-notes.index', $patient)">Lista</x-ui.button>
                @can('update', $soapNote)<x-ui.button variant="secondary" :href="route('clinical.patients.medical-record.soap-notes.edit', [$patient, $soapNote])" icon="pencil">Editar</x-ui.button>@endcan
                @can('correct', $soapNote)<x-ui.button variant="secondary" :href="route('clinical.patients.medical-record.soap-notes.correct', [$patient, $soapNote])" icon="git-branch">Corrigir</x-ui.button>@endcan
            </div>
        </div>

        <x-clinical.clinical-profile-summary :patient="$patient" :summary="$clinicalProfile" />

        <x-ui.card title="Diagnósticos vinculados e ativos" subtitle="Base diagnóstica disponível para a evolução médica.">
            <div class="grid gap-3 md:grid-cols-2">
                @forelse($soapNote->diagnoses()->latest()->get()->merge($patient->activeDiagnoses()->whereNull('soap_note_id')->latest()->limit(4)->get())->unique('id') as $diagnosis)
                    <x-clinical.diagnosis-card :diagnosis="$diagnosis" />
                @empty
                    <p class="text-sm text-slate-500">Sem diagnósticos estruturados para este paciente.</p>
                @endforelse
            </div>
        </x-ui.card>

        <div class="grid gap-4 lg:grid-cols-4">
            <x-clinical.patient-metric-card label="Autor" :value="$soapNote->createdBy?->full_name ?? 'N/I'" icon="user-round" />
            <x-clinical.patient-metric-card label="Finalização" :value="$soapNote->finalized_at?->format('d/m/Y H:i') ?? 'Rascunho'" icon="check-circle" />
            <x-clinical.patient-metric-card label="Entrada prontuário" :value="$soapNote->medical_record_entry_id ? '#'.$soapNote->medical_record_entry_id : 'Pendente'" icon="file-heart" />
            <x-clinical.patient-metric-card label="SOAP completo" :value="$soapNote->has_complete_soap ? 'Sim' : 'Parcial'" icon="layout-list" />
        </div>

        <div class="grid gap-4 lg:grid-cols-2">
            <x-clinical.soap-section-card title="Subjetivo" :content="$soapNote->subjective" icon="message-square-text" />
            <x-clinical.soap-section-card title="Objetivo" :content="$soapNote->objective" icon="activity" />
            <x-clinical.soap-section-card title="Avaliação" :content="$soapNote->assessment" icon="stethoscope" />
            <x-clinical.soap-section-card title="Plano" :content="$soapNote->plan" icon="clipboard-list" />
        </div>

        <div class="grid gap-4 lg:grid-cols-2">
            <x-ui.card title="Contexto clínico">
                <div class="grid gap-3 text-sm text-slate-700">
                    <p><span class="font-semibold text-slate-950">Queixa:</span> {{ $soapNote->main_complaint ?: 'Não registrada.' }}</p>
                    <p class="whitespace-pre-line"><span class="font-semibold text-slate-950">HDA:</span> {{ $soapNote->current_illness_history ?: 'Não registrada.' }}</p>
                    <p class="whitespace-pre-line"><span class="font-semibold text-slate-950">Exame físico:</span> {{ $soapNote->physical_exam ?: 'Não registrado.' }}</p>
                    <p class="whitespace-pre-line"><span class="font-semibold text-slate-950">Impressão:</span> {{ $soapNote->clinical_impression ?: 'Não registrada.' }}</p>
                    <p class="whitespace-pre-line"><span class="font-semibold text-slate-950">Conduta:</span> {{ $soapNote->conduct ?: 'Não registrada.' }}</p>
                </div>
            </x-ui.card>
            <x-ui.card title="Correções e versionamento">
                <x-clinical.soap-correction-timeline :note="$soapNote" />
            </x-ui.card>
        </div>

        <div class="flex flex-wrap justify-end gap-3">
            @can('finalize', $soapNote)
                <form method="POST" action="{{ route('clinical.patients.medical-record.soap-notes.finalize', [$patient, $soapNote]) }}">@csrf @method('PATCH')<x-ui.button icon="check">Finalizar evolução</x-ui.button></form>
            @endcan
            @can('cancel', $soapNote)
                <form method="POST" action="{{ route('clinical.patients.medical-record.soap-notes.cancel', [$patient, $soapNote]) }}" class="flex gap-2">
                    @csrf @method('PATCH')
                    <input name="reason" required placeholder="Justificativa do cancelamento" class="min-w-72 rounded-[var(--nc-radius-sm)] border border-[var(--nc-border)] px-3 py-2 text-sm">
                    <x-ui.button variant="danger" icon="x">Cancelar</x-ui.button>
                </form>
            @endcan
        </div>
    </div>
</x-layouts.app>
