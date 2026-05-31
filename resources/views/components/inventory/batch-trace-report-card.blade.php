@props(['report'])
<div class="border border-slate-200 bg-white p-3">
    <p class="font-semibold text-slate-900">{{ $report->title }}</p>
    <p class="text-sm text-slate-600">{{ $report->report_type?->label() }} · {{ optional($report->generated_at)->format('d/m/Y H:i') }}</p>
    <p class="text-xs text-slate-500">{{ $report->batch?->item?->name }} {{ $report->batch?->batch_number }}</p>
</div>
