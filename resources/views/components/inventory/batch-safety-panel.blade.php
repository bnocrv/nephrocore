@props(['batch'])
<section {{ $attributes->merge(['class' => 'rounded-[var(--nc-radius-md)] border border-slate-200 bg-white p-4']) }}>
    <div class="flex items-center justify-between"><h2 class="text-sm font-bold text-slate-950">Painel sanitário do lote</h2><x-inventory.batch-status-badge :status="$batch->status" /></div>
    <dl class="mt-3 grid gap-3 text-sm sm:grid-cols-3">
        <div><dt class="text-slate-500">Validade</dt><dd class="font-semibold">{{ $batch->expiration_date?->format('d/m/Y') ?? 'Sem validade' }}</dd></div>
        <div><dt class="text-slate-500">Saldo</dt><dd class="font-semibold">{{ $batch->quantity_available }}</dd></div>
        <div><dt class="text-slate-500">Bloqueios ativos</dt><dd class="font-semibold">{{ $batch->safetyBlocks->where('status', 'active')->count() }}</dd></div>
    </dl>
</section>
