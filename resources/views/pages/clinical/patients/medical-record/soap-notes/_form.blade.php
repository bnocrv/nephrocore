@php($editing = $soapNote?->exists)
<div class="grid gap-6 xl:grid-cols-[1fr_360px]">
    <div class="space-y-6">
        <x-ui.card title="Identificação da evolução" subtitle="Rascunhos podem ser ajustados até a finalização formal.">
            <div class="grid gap-4 md:grid-cols-2">
                <x-ui.input name="title" label="Título" :value="old('title', $soapNote->title)" placeholder="Evolução médica de rotina" />
                <x-ui.select name="confidentiality_level" label="Confidencialidade">
                    @foreach($confidentialities as $level)
                        <option value="{{ $level->value }}" @selected(old('confidentiality_level', $soapNote->confidentiality_level ?: 'normal') === $level->value)>{{ $level->label() }}</option>
                    @endforeach
                </x-ui.select>
                <x-ui.input name="main_complaint" label="Queixa principal" :value="old('main_complaint', $soapNote->main_complaint)" />
                <x-ui.input name="follow_up_at" label="Data de follow-up" type="datetime-local" :value="old('follow_up_at', $soapNote->follow_up_at?->format('Y-m-d\\TH:i'))" />
            </div>
            <div class="mt-4 grid gap-3 md:grid-cols-3">
                <label class="flex items-center gap-2 rounded-[var(--nc-radius-sm)] border border-slate-200 p-3 text-sm font-semibold text-slate-700"><input type="checkbox" name="is_important" value="1" @checked(old('is_important', $soapNote->is_important))> Importante</label>
                <label class="flex items-center gap-2 rounded-[var(--nc-radius-sm)] border border-slate-200 p-3 text-sm font-semibold text-slate-700"><input type="checkbox" name="requires_follow_up" value="1" @checked(old('requires_follow_up', $soapNote->requires_follow_up))> Requer follow-up</label>
                <label class="flex items-center gap-2 rounded-[var(--nc-radius-sm)] border border-red-200 bg-red-50 p-3 text-sm font-semibold text-red-700"><input type="checkbox" name="has_critical_alert" value="1" @checked(old('has_critical_alert', $soapNote->has_critical_alert))> Alerta crítico</label>
            </div>
            <div class="mt-4"><x-ui.input name="critical_alert_reason" label="Motivo do alerta crítico" :value="old('critical_alert_reason', $soapNote->critical_alert_reason)" /></div>
        </x-ui.card>

        <div class="grid gap-4 lg:grid-cols-2">
            <x-ui.card title="Subjetivo" subtitle="Relato, sintomas, queixa e percepção do paciente.">
                <x-ui.textarea name="subjective" label="S - Subjetivo" rows="9">{{ old('subjective', $soapNote->subjective) }}</x-ui.textarea>
                <x-ui.textarea name="current_illness_history" label="História da doença atual" rows="5">{{ old('current_illness_history', $soapNote->current_illness_history) }}</x-ui.textarea>
            </x-ui.card>
            <x-ui.card title="Objetivo" subtitle="Achados, exame físico e dados observáveis.">
                <x-ui.textarea name="objective" label="O - Objetivo" rows="9">{{ old('objective', $soapNote->objective) }}</x-ui.textarea>
                <x-ui.textarea name="physical_exam" label="Exame físico" rows="5">{{ old('physical_exam', $soapNote->physical_exam) }}</x-ui.textarea>
            </x-ui.card>
            <x-ui.card title="Avaliação" subtitle="Hipóteses, impressão e análise médica.">
                <x-ui.textarea name="assessment" label="A - Avaliação" rows="9">{{ old('assessment', $soapNote->assessment) }}</x-ui.textarea>
                <x-ui.textarea name="diagnostic_hypotheses" label="Hipóteses diagnósticas" rows="5">{{ old('diagnostic_hypotheses', $soapNote->diagnostic_hypotheses) }}</x-ui.textarea>
                <x-ui.textarea name="clinical_impression" label="Impressão clínica" rows="5">{{ old('clinical_impression', $soapNote->clinical_impression) }}</x-ui.textarea>
            </x-ui.card>
            <x-ui.card title="Plano" subtitle="Conduta, acompanhamento e plano assistencial.">
                <x-ui.textarea name="plan" label="P - Plano" rows="9">{{ old('plan', $soapNote->plan) }}</x-ui.textarea>
                <x-ui.textarea name="conduct" label="Conduta" rows="5">{{ old('conduct', $soapNote->conduct) }}</x-ui.textarea>
                <x-ui.textarea name="follow_up_plan" label="Plano de follow-up" rows="5">{{ old('follow_up_plan', $soapNote->follow_up_plan) }}</x-ui.textarea>
            </x-ui.card>
        </div>
    </div>

    <aside class="space-y-4">
        <x-clinical.clinical-profile-summary :patient="$patient" :summary="$clinicalProfile" />
        <x-ui.card title="Diagnósticos ativos">
            <div class="space-y-2">
                @forelse($patient->activeDiagnoses()->latest()->limit(5)->get() as $diagnosis)
                    <x-clinical.diagnosis-card :diagnosis="$diagnosis" />
                @empty
                    <p class="text-sm text-slate-500">Sem diagnósticos estruturados.</p>
                @endforelse
            </div>
            @can('create', [\App\Modules\Clinical\Models\PatientDiagnosis::class, $patient])
                <x-ui.button class="mt-3 w-full" variant="secondary" :href="route('clinical.patients.diagnoses.create', $patient)" icon="plus">Criar hipótese diagnóstica</x-ui.button>
            @endcan
        </x-ui.card>
        <x-ui.card title="Documentos recentes">
            <div class="space-y-2">
                @forelse($recentDocuments as $document)
                    <a href="{{ route('clinical.patients.documents.show', [$patient, $document]) }}" class="block rounded-[var(--nc-radius-sm)] border border-slate-200 p-3 text-sm font-semibold text-slate-700">{{ $document->title }}</a>
                @empty
                    <p class="text-sm text-slate-500">Sem documentos recentes.</p>
                @endforelse
            </div>
        </x-ui.card>
    </aside>
</div>

<div class="mt-6 flex flex-wrap justify-end gap-3">
    <x-ui.button variant="secondary" :href="route('clinical.patients.medical-record.soap-notes.index', $patient)">Voltar</x-ui.button>
    <x-ui.button icon="save">{{ $editing ? 'Atualizar rascunho' : 'Salvar rascunho' }}</x-ui.button>
</div>
