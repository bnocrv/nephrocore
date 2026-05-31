<x-layouts.app title="Compras Enterprise" active="inventory">
    <x-slot:actions><a href="{{ route('purchases.orders.create') }}" class="rounded-[var(--nc-radius-sm)] bg-slate-950 px-3 py-2 text-sm font-semibold text-white">Novo pedido</a></x-slot:actions>
    <div class="space-y-5">
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            @foreach(['open_orders'=>'Pedidos em aberto','pending_approval'=>'Aguardando aprovação','late_orders'=>'Atrasados','pending_receipts'=>'Recebimentos pendentes','emergency_orders'=>'Emergenciais','suspended_suppliers'=>'Fornecedores suspensos','items_below_minimum'=>'Itens abaixo mínimo','monthly_purchase_value'=>'Valor comprado no mês'] as $key => $label)
                <div class="rounded-[var(--nc-radius-md)] border border-slate-200 bg-white p-4"><p class="text-xs font-semibold uppercase text-slate-500">{{ $label }}</p><strong class="mt-2 block text-2xl text-slate-950">{{ $key === 'monthly_purchase_value' ? 'R$ '.number_format($metrics[$key] ?? 0, 2, ',', '.') : ($metrics[$key] ?? 0) }}</strong></div>
            @endforeach
        </div>
        <section class="rounded-[var(--nc-radius-md)] border border-slate-200 bg-slate-50 p-4"><h2 class="mb-3 text-sm font-bold text-slate-950">Sugestões críticas</h2><div class="grid gap-3 lg:grid-cols-3">@forelse($suggestions as $suggestion)<x-purchases.purchase-suggestion-card :suggestion="$suggestion" />@empty<p class="text-sm text-slate-500">Sem sugestões de compra.</p>@endforelse</div></section>
    </div>
</x-layouts.app>
