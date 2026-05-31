<div class="grid gap-6 xl:grid-cols-[1fr_360px]">
    <div class="space-y-6">
        <x-ui.card title="Identificação clínica" subtitle="Base permanente do perfil clínico do paciente.">
            <div class="grid gap-4 md:grid-cols-2">
                <x-ui.select name="condition_type" label="Tipo" required>@foreach($types as $type)<option value="{{ $type->value }}" @selected(old('condition_type', $condition->condition_type) === $type->value)>{{ $type->label() }}</option>@endforeach</x-ui.select>
                <x-ui.input name="name" label="Nome clínico" :value="old('name', $condition->name)" required />
                <x-ui.input name="cid10_code" label="CID-10" :value="old('cid10_code', $condition->cid10_code)" />
                <x-ui.input name="cid10_description" label="Descrição CID-10" :value="old('cid10_description', $condition->cid10_description)" />
                <x-ui.select name="status" label="Status">@foreach($statuses as $status)<option value="{{ $status->value }}" @selected(old('status', $condition->status ?: 'active') === $status->value)>{{ $status->label() }}</option>@endforeach</x-ui.select>
                <x-ui.select name="severity" label="Gravidade"><option value="">Não definida</option>@foreach($severities as $severity)<option value="{{ $severity->value }}" @selected(old('severity', $condition->severity) === $severity->value)>{{ $severity->label() }}</option>@endforeach</x-ui.select>
                <x-ui.input type="date" name="diagnosed_at" label="Diagnosticada em" :value="old('diagnosed_at', $condition->diagnosed_at?->format('Y-m-d'))" />
                <x-ui.input type="date" name="started_at" label="Início clínico" :value="old('started_at', $condition->started_at?->format('Y-m-d'))" />
            </div>
        </x-ui.card>
        <x-ui.card title="Conduta e restrições">
            <div class="grid gap-4">
                <x-ui.textarea name="treatment_notes" label="Tratamento / acompanhamento">{{ old('treatment_notes', $condition->treatment_notes) }}</x-ui.textarea>
                <x-ui.textarea name="restrictions" label="Restrições assistenciais">{{ old('restrictions', $condition->restrictions) }}</x-ui.textarea>
                <x-ui.textarea name="contraindications" label="Contraindicações">{{ old('contraindications', $condition->contraindications) }}</x-ui.textarea>
                <x-ui.textarea name="precautions" label="Precauções">{{ old('precautions', $condition->precautions) }}</x-ui.textarea>
                <x-ui.textarea name="clinical_notes" label="Observações médicas">{{ old('clinical_notes', $condition->clinical_notes) }}</x-ui.textarea>
            </div>
        </x-ui.card>
    </div>
    <aside class="space-y-6">
        <x-ui.card title="Marcadores clínicos">
            <div class="space-y-3 text-sm">
                @foreach(['is_chronic' => 'Condição crônica', 'is_contagious' => 'Contagiosa', 'requires_isolation' => 'Requer isolamento', 'requires_alert' => 'Exibir alerta clínico', 'under_treatment' => 'Em tratamento'] as $field => $label)
                    <label class="flex items-center gap-3 rounded-[var(--nc-radius-sm)] border border-[var(--nc-border)] p-3"><input type="checkbox" name="{{ $field }}" value="1" @checked(old($field, $condition->exists ? $condition->{$field} : $field === 'under_treatment')) class="rounded border-slate-300"><span class="font-medium text-slate-700">{{ $label }}</span></label>
                @endforeach
                <label class="flex items-center gap-3 rounded-[var(--nc-radius-sm)] border border-[var(--nc-border)] p-3"><input type="checkbox" name="controlled" value="1" @checked(old('controlled', $condition->controlled)) class="rounded border-slate-300"><span class="font-medium text-slate-700">Controlada clinicamente</span></label>
            </div>
        </x-ui.card>
    </aside>
</div>
