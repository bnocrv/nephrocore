@props(['record'])
<article {{ $attributes->merge(['class' => 'rounded-[var(--nc-radius-sm)] border border-slate-200 bg-white p-3 text-sm']) }}>
    <strong class="text-slate-950">{{ $record->item?->name }}</strong>
    <p class="text-slate-600">Lote {{ $record->batch?->batch_number }} · {{ $record->quantity }} · {{ $record->disposal_reason?->label() }} · {{ $record->disposed_at?->format('d/m/Y H:i') }}</p>
</article>
