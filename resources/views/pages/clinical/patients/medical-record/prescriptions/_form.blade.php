<x-ui.card title="Dados da prescrição" subtitle="Prescrições finalizadas não podem ser editadas diretamente.">
    <div class="grid gap-4 md:grid-cols-2">
        <x-ui.input name="title" label="Título" :value="old('title', $prescription->title)" placeholder="Prescrição médica" />
        <x-ui.select name="prescription_type" label="Tipo">@foreach($types as $type)<option value="{{ $type->value }}" @selected(old('prescription_type', $prescription->prescription_type ?: 'medication')===$type->value)>{{ $type->label() }}</option>@endforeach</x-ui.select>
        <x-ui.input name="prescribed_at" label="Data da prescrição" type="datetime-local" :value="old('prescribed_at', ($prescription->prescribed_at ?: now())->format('Y-m-d\\TH:i'))" />
        <x-ui.input name="starts_at" label="Início" type="datetime-local" :value="old('starts_at', $prescription->starts_at?->format('Y-m-d\\TH:i'))" />
        <x-ui.input name="ends_at" label="Fim" type="datetime-local" :value="old('ends_at', $prescription->ends_at?->format('Y-m-d\\TH:i'))" />
        <label class="mt-7 flex items-center gap-2 rounded-[var(--nc-radius-sm)] border border-slate-200 px-3 py-2 text-sm font-semibold text-slate-700"><input type="checkbox" name="is_important" value="1" @checked(old('is_important', $prescription->is_important))> Importante</label>
    </div>
    <div class="mt-4 grid gap-4 md:grid-cols-2"><x-ui.textarea name="general_instructions" label="Instruções gerais">{{ old('general_instructions', $prescription->general_instructions) }}</x-ui.textarea><x-ui.textarea name="clinical_notes" label="Observações clínicas">{{ old('clinical_notes', $prescription->clinical_notes) }}</x-ui.textarea></div>
</x-ui.card>
<div class="mt-6 flex justify-end gap-3"><x-ui.button variant="secondary" :href="route('clinical.patients.medical-record.prescriptions.index',$patient)">Voltar</x-ui.button><x-ui.button icon="save">Salvar rascunho</x-ui.button></div>
