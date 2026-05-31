@csrf
@if($examRequest?->exists) @method('PUT') @endif
<div class="grid gap-6 lg:grid-cols-[1fr_320px]">
    <div class="space-y-4">
        <x-ui.card>
            <div class="grid gap-4 md:grid-cols-2">
                <x-ui.select name="priority" label="Prioridade" required>
                    @foreach($priorities as $priority)<option value="{{ $priority->value }}" @selected(old('priority', $examRequest->priority ?? 'routine') === $priority->value)>{{ $priority->label() }}</option>@endforeach
                </x-ui.select>
                <x-ui.input type="datetime-local" name="collection_expected_at" label="Coleta prevista" :value="old('collection_expected_at', $examRequest->collection_expected_at?->format('Y-m-d\\TH:i'))" />
            </div>
            <div class="mt-4 space-y-4"><x-ui.textarea name="clinical_indication" label="Indicação clínica">{{ old('clinical_indication', $examRequest->clinical_indication) }}</x-ui.textarea><x-ui.textarea name="justification" label="Justificativa">{{ old('justification', $examRequest->justification) }}</x-ui.textarea><x-ui.textarea name="notes" label="Observações">{{ old('notes', $examRequest->notes) }}</x-ui.textarea></div>
        </x-ui.card>
        <x-ui.card><div class="flex justify-end"><x-ui.button icon="save">Salvar solicitação</x-ui.button></div></x-ui.card>
    </div>
    <div class="space-y-4"><x-clinical.clinical-profile-summary :patient="$patient" :summary="$clinicalProfile" /><x-ui.card><h2 class="text-sm font-semibold text-slate-950">Catálogo inicial</h2><div class="mt-3 space-y-2">@foreach($catalogItems->take(12) as $item)<div class="rounded-[var(--nc-radius-sm)] border border-slate-200 p-3"><p class="text-sm font-medium text-slate-800">{{ $item->name }}</p><p class="text-xs text-slate-500">{{ $item->display_category }} · {{ $item->reference_range ?: 'sem referência' }}</p></div>@endforeach</div></x-ui.card></div>
</div>
