@props(['examRequest', 'patient'])
<a href="{{ route('clinical.patients.medical-record.exams.show', [$patient, $examRequest]) }}" class="block rounded-[var(--nc-radius-sm)] border border-slate-200 bg-white p-4 hover:border-cyan-300">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <p class="text-sm font-semibold text-slate-950">{{ $examRequest->request_number }}</p>
            <p class="mt-1 text-xs text-slate-500">{{ $examRequest->requested_at?->format('d/m/Y H:i') ?? $examRequest->created_at?->format('d/m/Y H:i') }} · {{ $examRequest->items_count ?? $examRequest->items->count() }} itens</p>
        </div>
        <div class="flex flex-wrap gap-2"><x-clinical.exam-status-badge :status="$examRequest->status" /><x-clinical.exam-priority-badge :priority="$examRequest->priority" />@if($examRequest->is_critical)<x-ui.badge variant="danger" dot>Crítico</x-ui.badge>@endif</div>
    </div>
    <p class="mt-3 text-sm text-slate-600">{{ $examRequest->clinical_indication ?: $examRequest->items->pluck('exam_name')->take(4)->join(', ') }}</p>
</a>
