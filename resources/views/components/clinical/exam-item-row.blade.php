@props(['item'])
<div class="rounded-[var(--nc-radius-sm)] border border-slate-200 bg-white p-4">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div><p class="text-sm font-semibold text-slate-950">{{ $item->exam_name }}</p><p class="mt-1 text-xs text-slate-500">{{ $item->exam_code ?: 'Sem código' }} · {{ $item->display_category ?: 'Categoria livre' }}</p></div>
        <div class="flex flex-wrap gap-2"><x-clinical.exam-status-badge :status="$item->status" /><x-clinical.exam-result-flag :item="$item" /></div>
    </div>
    <p class="mt-3 text-sm text-slate-700">{{ $item->result_summary }}</p>
    @if($item->reference_range)<p class="mt-1 text-xs text-slate-500">Referência: {{ $item->reference_range }}</p>@endif
    @if($item->critical_reason)<p class="mt-2 text-sm font-medium text-red-700">{{ $item->critical_reason }}</p>@endif
</div>
