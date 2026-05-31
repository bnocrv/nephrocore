<x-layouts.app title="Prescrição Médica" active="clinical" :breadcrumbs="[['label'=>'Pacientes','href'=>route('clinical.patients.index')],['label'=>$patient->display_name,'href'=>route('clinical.patients.show',$patient)],['label'=>'Prescrições','href'=>route('clinical.patients.medical-record.prescriptions.index',$patient)],['label'=>$prescription->prescription_number]]">
    <div class="space-y-6">
        <div class="flex flex-wrap justify-between gap-3"><div><h1 class="text-xl font-semibold text-slate-950">{{ $prescription->title ?: 'Prescrição médica' }}</h1><p class="mt-1 text-sm text-slate-500">{{ $prescription->prescription_number }} · {{ $prescription->createdBy?->full_name }} · {{ $prescription->prescribed_at?->format('d/m/Y H:i') }}</p><div class="mt-3 flex flex-wrap gap-2"><x-clinical.prescription-status-badge :status="$prescription->status" /><x-ui.badge variant="info">{{ $prescription->display_type }}</x-ui.badge>@if($prescription->is_important)<x-ui.badge variant="danger" dot>Importante</x-ui.badge>@endif</div></div><div class="flex flex-wrap gap-2">@can('update',$prescription)<x-ui.button variant="secondary" :href="route('clinical.patients.medical-record.prescriptions.edit',[$patient,$prescription])" icon="pencil">Editar</x-ui.button>@endcan</div></div>
        <x-clinical.prescription-alert-banner :prescription="$prescription" />
        <div class="grid gap-3 sm:grid-cols-4"><x-clinical.patient-metric-card label="Itens" :value="$prescription->items->count()" icon="pill" /><x-clinical.patient-metric-card label="Alertas" :value="$prescription->items->where('has_allergy_alert',true)->count()+$prescription->items->where('has_dosage_alert',true)->count()" icon="alert-triangle" /><x-clinical.patient-metric-card label="Finalização" :value="$prescription->finalized_at?->format('d/m/Y H:i') ?: 'Rascunho'" icon="check-circle" /><x-clinical.patient-metric-card label="Prontuário" :value="$prescription->medical_record_entry_id ? '#'.$prescription->medical_record_entry_id : 'Pendente'" icon="file-heart" /></div>
        <x-ui.card title="Itens prescritos"><div class="space-y-3">@forelse($prescription->items as $item)<x-clinical.prescription-item-card :item="$item" :patient="$patient" :prescription="$prescription" />@empty<x-ui.empty-state icon="pill" title="Sem itens" description="Inclua medicamentos, soluções ou orientações antes de finalizar." />@endforelse</div></x-ui.card>
        @can('update',$prescription)
            <x-ui.card title="Incluir item" subtitle="Alertas clínicos são sinalizados, sem bloqueio automático.">
                <form method="POST" action="{{ route('clinical.patients.medical-record.prescriptions.items.store',[$patient,$prescription]) }}" class="grid gap-4 md:grid-cols-3">@csrf
                    <x-ui.input name="medication_name" label="Medicamento" /><x-ui.input name="generic_name" label="Genérico" /><x-ui.input name="therapeutic_class" label="Classe" />
                    <x-ui.input name="dosage" label="Dose" /><x-ui.input name="dosage_unit" label="Unidade" />
                    <x-ui.select name="route" label="Via">@foreach($routes as $route)<option value="{{ $route->value }}">{{ $route->label() }}</option>@endforeach</x-ui.select>
                    <x-ui.select name="frequency" label="Frequência">@foreach($frequencies as $frequency)<option value="{{ $frequency->value }}">{{ $frequency->label() }}</option>@endforeach</x-ui.select>
                    <x-ui.input name="administration_schedule" label="Horários" placeholder="08:00, 20:00" />
                    <x-ui.input name="duration_value" label="Duração" type="number" />
                    <x-ui.select name="duration_unit" label="Unidade duração"><option value="">Não definida</option>@foreach($durationUnits as $unit)<option value="{{ $unit->value }}">{{ $unit->label() }}</option>@endforeach</x-ui.select>
                    <div class="md:col-span-3"><x-ui.textarea name="instructions" label="Orientações"></x-ui.textarea></div>
                    <div class="md:col-span-3 flex justify-end"><x-ui.button icon="plus">Adicionar item</x-ui.button></div>
                </form>
            </x-ui.card>
        @endcan
        <div class="flex flex-wrap justify-end gap-3">
            @can('finalize',$prescription)<form method="POST" action="{{ route('clinical.patients.medical-record.prescriptions.finalize',[$patient,$prescription]) }}">@csrf @method('PATCH')<x-ui.button icon="check">Finalizar</x-ui.button></form>@endcan
            @can('suspend',$prescription)<form method="POST" action="{{ route('clinical.patients.medical-record.prescriptions.suspend',[$patient,$prescription]) }}" class="flex gap-2">@csrf @method('PATCH')<input name="reason" required placeholder="Motivo da suspensão" class="rounded-[var(--nc-radius-sm)] border border-[var(--nc-border)] px-3 py-2 text-sm"><x-ui.button variant="secondary" icon="pause">Suspender</x-ui.button></form>@endcan
            @can('cancel',$prescription)<form method="POST" action="{{ route('clinical.patients.medical-record.prescriptions.cancel',[$patient,$prescription]) }}" class="flex gap-2">@csrf @method('PATCH')<input name="reason" required placeholder="Motivo do cancelamento" class="rounded-[var(--nc-radius-sm)] border border-[var(--nc-border)] px-3 py-2 text-sm"><x-ui.button variant="danger" icon="x">Cancelar</x-ui.button></form>@endcan
        </div>
    </div>
</x-layouts.app>
