@props(['diagnosis'])
<div {{ $attributes->merge(['class' => 'rounded-[var(--nc-radius-sm)] border border-slate-200 bg-white p-4']) }}>
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <p class="text-sm font-semibold text-slate-950">{{ $diagnosis->diagnosis_name }}</p>
            <p class="mt-1 text-xs text-slate-500">{{ $diagnosis->display_code }}</p>
        </div>
        <x-clinical.diagnosis-status-badge :status="$diagnosis->status" />
    </div>
    <div class="mt-3 flex flex-wrap gap-2">
        <x-clinical.diagnosis-type-badge :type="$diagnosis->diagnosis_type" />
        <x-clinical.diagnosis-severity-badge :severity="$diagnosis->severity" />
        @if($diagnosis->is_primary)<span class="rounded-full bg-indigo-50 px-2.5 py-1 text-xs font-semibold text-indigo-700 ring-1 ring-indigo-200">Principal</span>@endif
        @if($diagnosis->is_main_nephrology_diagnosis)<span class="rounded-full bg-blue-50 px-2.5 py-1 text-xs font-semibold text-blue-700 ring-1 ring-blue-200">Nefrológico</span>@endif
    </div>
</div>
