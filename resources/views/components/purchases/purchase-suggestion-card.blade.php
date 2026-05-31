@props(['suggestion'])
<div class="rounded-[var(--nc-radius-md)] border border-slate-200 bg-white p-4">
    <div class="flex items-start justify-between gap-3"><strong>{{ $suggestion['item']->name }}</strong><span class="rounded-full bg-amber-100 px-2 py-1 text-xs font-semibold text-amber-800">{{ $suggestion['priority'] }}</span></div>
    <p class="mt-1 text-sm text-slate-600">Saldo {{ number_format($suggestion['balance'], 3, ',', '.') }} · sugerido {{ number_format($suggestion['suggested_quantity'], 3, ',', '.') }}</p>
    <p class="mt-2 text-xs text-slate-500">{{ implode(' · ', $suggestion['reasons']) }}</p>
</div>
