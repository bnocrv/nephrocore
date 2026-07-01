@props(['insurance'])
<article class="rounded-[var(--nc-radius-md)] border border-slate-200 bg-white p-4">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <p class="font-bold text-slate-950">{{ $insurance->provider?->trade_name ?: $insurance->provider?->legal_name }}</p>
            <p class="text-sm text-slate-500">{{ $insurance->plan?->name ?? 'Plano não informado' }} · {{ $insurance->membership_number }}</p>
        </div>
        <div class="flex gap-2">
            @if($insurance->is_primary)<span class="rounded-full bg-cyan-50 px-2.5 py-1 text-xs font-bold text-cyan-800 ring-1 ring-cyan-100">Principal</span>@endif
            <x-billing.insurance-status-badge :status="$insurance->status" />
        </div>
    </div>
    <p class="mt-3 text-xs font-semibold text-slate-500">Vigência: {{ $insurance->valid_from?->format('d/m/Y') ?? '-' }} até {{ $insurance->valid_until?->format('d/m/Y') ?? 'indeterminada' }}</p>
</article>
