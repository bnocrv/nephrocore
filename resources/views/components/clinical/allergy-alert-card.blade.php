@props(['allergy'])
<div class="rounded-[var(--nc-radius-sm)] border border-red-200 bg-red-50 p-3">
    <div class="flex items-start justify-between gap-3">
        <div>
            <p class="text-sm font-semibold text-red-950">{{ $allergy->display_name }}</p>
            <p class="mt-1 text-xs leading-5 text-red-700">{{ $allergy->typeLabel() }} · {{ $allergy->alert_summary }}</p>
        </div>
        <span class="shrink-0 rounded-[var(--nc-radius-sm)] bg-red-600 px-2 py-1 text-xs font-semibold text-white">{{ $allergy->human_severity }}</span>
    </div>
</div>
