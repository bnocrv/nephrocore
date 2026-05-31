@props(['order'])
<a href="{{ route('purchases.orders.show', $order) }}" class="block rounded-[var(--nc-radius-md)] border border-slate-200 bg-white p-4 shadow-sm">
    <div class="flex items-center justify-between gap-3"><strong>{{ $order->order_number }}</strong><x-purchases.purchase-order-status-badge :status="$order->status" /></div>
    <p class="mt-1 text-sm text-slate-600">{{ $order->supplier?->trade_name ?: $order->supplier?->legal_name }} · R$ {{ number_format((float) $order->total, 2, ',', '.') }}</p>
    <div class="mt-2"><x-purchases.purchase-priority-badge :priority="$order->priority" /></div>
</a>
