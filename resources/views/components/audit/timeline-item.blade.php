@props(['log'])

<div class="flex gap-3 rounded-[var(--nc-radius-sm)] border border-slate-200 bg-white p-4">
    <span class="mt-1 flex size-9 items-center justify-center rounded-full bg-cyan-50 text-cyan-800 ring-1 ring-cyan-100">
        <x-ui.icon name="activity" size="16" />
    </span>
    <div class="min-w-0 flex-1">
        <div class="flex flex-wrap items-center gap-2">
            <p class="font-semibold text-slate-950">{{ $log->description }}</p>
            <x-audit.severity-badge :severity="$log->severity" />
            <x-audit.status-badge :status="$log->status" />
        </div>
        <p class="mt-1 text-sm text-slate-500">{{ $log->event }} por {{ $log->user?->email ?? 'sistema' }}</p>
        <p class="mt-2 text-xs font-semibold text-slate-400">{{ $log->occurred_at?->format('d/m/Y H:i:s') }} · {{ $log->ip_address ?: 'sem IP' }}</p>
    </div>
</div>
