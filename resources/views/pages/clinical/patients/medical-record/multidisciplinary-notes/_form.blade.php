@php($selectedDiscipline = old('discipline', $note->discipline ?: 'nursing'))
<div class="grid gap-6 xl:grid-cols-[1fr_360px]">
    <div class="space-y-6">
        <x-ui.card title="Identificação da evolução" subtitle="Notas finalizadas geram entrada no prontuário e não são editadas diretamente.">
            <div class="grid gap-4 md:grid-cols-2">
                <x-ui.select name="discipline" label="Disciplina">
                    @foreach($disciplines as $discipline)<option value="{{ $discipline->value }}" @selected($selectedDiscipline === $discipline->value)>{{ $discipline->label() }}</option>@endforeach
                </x-ui.select>
                <x-ui.select name="confidentiality_level" label="Confidencialidade">
                    @foreach($confidentialities as $level)<option value="{{ $level->value }}" @selected(old('confidentiality_level', $note->confidentiality_level ?: 'normal') === $level->value)>{{ $level->label() }}</option>@endforeach
                </x-ui.select>
                <x-ui.input name="title" label="Título" :value="old('title', $note->title)" placeholder="Evolução assistencial" />
                <x-ui.input name="follow_up_at" label="Data de follow-up" type="datetime-local" :value="old('follow_up_at', $note->follow_up_at?->format('Y-m-d\\TH:i'))" />
            </div>
            <div class="mt-4 grid gap-3 md:grid-cols-2">
                <label class="flex items-center gap-2 rounded-[var(--nc-radius-sm)] border border-slate-200 p-3 text-sm font-semibold text-slate-700"><input type="checkbox" name="is_important" value="1" @checked(old('is_important', $note->is_important))> Importante</label>
                <label class="flex items-center gap-2 rounded-[var(--nc-radius-sm)] border border-slate-200 p-3 text-sm font-semibold text-slate-700"><input type="checkbox" name="requires_follow_up" value="1" @checked(old('requires_follow_up', $note->requires_follow_up))> Requer follow-up</label>
            </div>
            <div class="mt-4"><x-ui.input name="follow_up_reason" label="Motivo do follow-up" :value="old('follow_up_reason', $note->follow_up_reason)" /></div>
        </x-ui.card>
        <div class="grid gap-4 lg:grid-cols-2">
            <x-ui.card title="Resumo e achados">
                <x-ui.textarea name="subjective_summary" label="Resumo subjetivo" rows="5">{{ old('subjective_summary', $note->subjective_summary) }}</x-ui.textarea>
                <x-ui.textarea name="objective_findings" label="Achados objetivos" rows="5">{{ old('objective_findings', $note->objective_findings) }}</x-ui.textarea>
            </x-ui.card>
            <x-ui.card title="Avaliação e plano">
                <x-ui.textarea name="assessment" label="Avaliação" rows="5">{{ old('assessment', $note->assessment) }}</x-ui.textarea>
                <x-ui.textarea name="plan" label="Plano/conduta" rows="5">{{ old('plan', $note->plan) }}</x-ui.textarea>
            </x-ui.card>
        </div>
        <x-ui.card title="Campos estruturados por disciplina" subtitle="Preencha os campos sugeridos da área selecionada.">
            <div class="grid gap-4 md:grid-cols-2">
                @foreach(($fieldMap[$selectedDiscipline] ?? []) as $key => $label)
                    <x-ui.textarea :name="'structured_data['.$key.']'" :label="$label" rows="4">{{ old('structured_data.'.$key, data_get($note->structured_data, $key)) }}</x-ui.textarea>
                @endforeach
            </div>
        </x-ui.card>
        <x-ui.card title="Notas profissionais">
            <x-ui.textarea name="professional_notes" label="Registro profissional" rows="8">{{ old('professional_notes', $note->professional_notes) }}</x-ui.textarea>
        </x-ui.card>
    </div>
    <aside class="space-y-4">
        <x-clinical.clinical-profile-summary :patient="$patient" :summary="$clinicalProfile" />
    </aside>
</div>
<div class="mt-6 flex flex-wrap justify-end gap-3">
    <x-ui.button variant="secondary" :href="route('clinical.patients.medical-record.multidisciplinary-notes.index', $patient)">Voltar</x-ui.button>
    <x-ui.button icon="save">{{ $note?->exists ? 'Atualizar rascunho' : 'Salvar rascunho' }}</x-ui.button>
</div>
