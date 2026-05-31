@props(['run'])
<x-ui.card>
    <div class="flex items-start justify-between gap-3">
        <div>
            <p class="text-xs font-semibold uppercase text-slate-500">{{ $run->template?->display_type }}</p>
            <h3 class="font-semibold text-slate-950">{{ $run->template?->name }}</h3>
            <p class="text-sm text-slate-500">{{ $run->patient?->display_name ?? 'Sem paciente vinculado' }}</p>
        </div>
        <x-clinical.nursing-checklist-status-badge :status="$run->status"/>
    </div>
    <div class="mt-4"><x-clinical.nursing-checklist-progress :run="$run"/></div>
    <div class="mt-4 flex flex-wrap gap-2 text-xs text-slate-500">
        <span>Início: {{ $run->started_at?->format('d/m/Y H:i') ?? '-' }}</span>
        <span>Assinatura: {{ $run->signed_at?->format('d/m/Y H:i') ?? 'pendente' }}</span>
    </div>
    <x-ui.button class="mt-4" size="sm" variant="secondary" :href="route('clinical.nursing.checklists.runs.show', $run)">Executar</x-ui.button>
</x-ui.card>
