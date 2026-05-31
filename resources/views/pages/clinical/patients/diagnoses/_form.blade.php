<div class="grid gap-6 xl:grid-cols-[1fr_360px]">
    <div class="space-y-6">
        <x-ui.card title="Identificação diagnóstica" subtitle="CID-10, CIAP-2 ou referência customizada controlada.">
            <div class="grid gap-4 md:grid-cols-2">
                <x-ui.select name="diagnostic_code_reference_id" label="Referência CID/CIAP"><option value="">Selecionar manualmente</option>@foreach($references as $reference)<option value="{{ $reference->id }}" @selected(old('diagnostic_code_reference_id', $diagnosis->diagnostic_code_reference_id) == $reference->id)>{{ $reference->display_system }} {{ $reference->code }} · {{ $reference->short_description }}</option>@endforeach</x-ui.select>
                <x-ui.select name="code_system" label="Sistema"><option value="">Sem sistema</option>@foreach($systems as $system)<option value="{{ $system->value }}" @selected(old('code_system', $diagnosis->code_system) === $system->value)>{{ $system->label() }}</option>@endforeach</x-ui.select>
                <x-ui.input name="code" label="Código" :value="old('code', $diagnosis->code)" />
                <x-ui.input name="diagnosis_name" label="Nome do diagnóstico" :value="old('diagnosis_name', $diagnosis->diagnosis_name)" />
                <x-ui.select name="diagnosis_type" label="Tipo" required>@foreach($types as $type)<option value="{{ $type->value }}" @selected(old('diagnosis_type', $diagnosis->diagnosis_type ?: 'secondary') === $type->value)>{{ $type->label() }}</option>@endforeach</x-ui.select>
                <x-ui.select name="status" label="Status" required>@foreach($statuses as $status)<option value="{{ $status->value }}" @selected(old('status', $diagnosis->status ?: 'suspected') === $status->value)>{{ $status->label() }}</option>@endforeach</x-ui.select>
                <x-ui.select name="severity" label="Gravidade"><option value="">Não definida</option>@foreach($severities as $severity)<option value="{{ $severity->value }}" @selected(old('severity', $diagnosis->severity) === $severity->value)>{{ $severity->label() }}</option>@endforeach</x-ui.select>
                <x-ui.select name="chronicity" label="Cronicidade"><option value="">Não definida</option>@foreach($chronicities as $chronicity)<option value="{{ $chronicity->value }}" @selected(old('chronicity', $diagnosis->chronicity) === $chronicity->value)>{{ $chronicity->label() }}</option>@endforeach</x-ui.select>
                <x-ui.input type="date" name="diagnosed_at" label="Data do diagnóstico" :value="old('diagnosed_at', $diagnosis->diagnosed_at?->format('Y-m-d'))" />
                <x-ui.input type="datetime-local" name="follow_up_at" label="Follow-up" :value="old('follow_up_at', $diagnosis->follow_up_at?->format('Y-m-d\\TH:i'))" />
            </div>
        </x-ui.card>
        <x-ui.card title="Evidências e conduta">
            <div class="grid gap-4">
                <x-ui.textarea name="diagnosis_description" label="Descrição">{{ old('diagnosis_description', $diagnosis->diagnosis_description) }}</x-ui.textarea>
                <x-ui.textarea name="evidence" label="Evidências clínicas">{{ old('evidence', $diagnosis->evidence) }}</x-ui.textarea>
                <x-ui.textarea name="clinical_notes" label="Notas clínicas">{{ old('clinical_notes', $diagnosis->clinical_notes) }}</x-ui.textarea>
                <x-ui.textarea name="treatment_direction" label="Direção terapêutica">{{ old('treatment_direction', $diagnosis->treatment_direction) }}</x-ui.textarea>
            </div>
        </x-ui.card>
    </div>
    <aside class="space-y-6">
        <x-ui.card title="Vínculos clínicos">
            <div class="space-y-4">
                <x-ui.select name="soap_note_id" label="Evolução SOAP"><option value="">Sem vínculo</option>@foreach($soapNotes as $note)<option value="{{ $note->id }}" @selected(old('soap_note_id', $diagnosis->soap_note_id) == $note->id)>{{ $note->title ?: $note->note_number ?: 'SOAP #'.$note->id }}</option>@endforeach</x-ui.select>
                <x-ui.select name="clinical_condition_id" label="Comorbidade relacionada"><option value="">Sem vínculo</option>@foreach($conditions as $condition)<option value="{{ $condition->id }}" @selected(old('clinical_condition_id', $diagnosis->clinical_condition_id) == $condition->id)>{{ $condition->display_name }}</option>@endforeach</x-ui.select>
            </div>
        </x-ui.card>
        <x-ui.card title="Marcadores">
            <div class="space-y-3 text-sm">
                @foreach(['is_primary' => 'Diagnóstico principal', 'is_main_nephrology_diagnosis' => 'Diagnóstico nefrológico base', 'requires_follow_up' => 'Requer follow-up', 'requires_alert' => 'Exibir alerta diagnóstico'] as $field => $label)
                    <label class="flex items-center gap-3 rounded-[var(--nc-radius-sm)] border border-[var(--nc-border)] p-3"><input type="checkbox" name="{{ $field }}" value="1" @checked(old($field, $diagnosis->{$field})) class="rounded border-slate-300"><span class="font-medium text-slate-700">{{ $label }}</span></label>
                @endforeach
            </div>
        </x-ui.card>
    </aside>
</div>
