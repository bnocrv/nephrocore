@props(['alert'])
<article {{ $attributes->merge(['class' => 'rounded-[var(--nc-radius-sm)] border border-red-100 bg-white p-3 text-sm']) }}>
    <div class="flex items-center justify-between gap-3"><strong class="text-slate-950">{{ $alert->item?->name }}</strong><x-inventory.expiration-alert-badge :level="$alert->alert_level" /></div>
    <p class="mt-1 text-slate-600">Lote {{ $alert->batch?->batch_number }} · Recall {{ $alert->recall?->recall_number }} · {{ $alert->patients_impacted_count }} paciente(s), {{ $alert->sessions_impacted_count }} sessão(ões).</p>
</article>
