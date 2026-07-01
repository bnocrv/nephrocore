<x-layouts.app title="Compras Enterprise" active="inventory">
    <div class="space-y-5">
        <x-ui.page-intro eyebrow="Suprimentos" title="Compras Enterprise" description="Acompanhe pedidos, aprovações, recebimentos pendentes e sugestões críticas de compra." icon="shopping-cart">
            <x-ui.button :href="route('purchases.orders.create')" icon="plus">Novo pedido</x-ui.button>
            <x-ui.button :href="route('purchases.orders.index')" variant="secondary" icon="clipboard-list">Pedidos</x-ui.button>
        </x-ui.page-intro>

        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            @foreach([
                'open_orders' => ['label' => 'Pedidos em aberto', 'tone' => 'primary'],
                'pending_approval' => ['label' => 'Aguardando aprovação', 'tone' => 'warning'],
                'late_orders' => ['label' => 'Atrasados', 'tone' => 'danger'],
                'pending_receipts' => ['label' => 'Recebimentos pendentes', 'tone' => 'primary'],
                'emergency_orders' => ['label' => 'Emergenciais', 'tone' => 'danger'],
                'suspended_suppliers' => ['label' => 'Fornecedores suspensos', 'tone' => 'neutral'],
                'items_below_minimum' => ['label' => 'Itens abaixo mínimo', 'tone' => 'warning'],
                'monthly_purchase_value' => ['label' => 'Valor comprado no mês', 'tone' => 'success'],
            ] as $key => $meta)
                <x-ui.stat-card :label="$meta['label']" :value="$key === 'monthly_purchase_value' ? 'R$ '.number_format($metrics[$key] ?? 0, 2, ',', '.') : ($metrics[$key] ?? 0)" :tone="$meta['tone']" />
            @endforeach
        </div>

        <x-ui.card title="Sugestões críticas" subtitle="Itens com maior prioridade operacional para reposição.">
            <div class="grid gap-3 lg:grid-cols-3">
                @forelse($suggestions as $suggestion)
                    <x-purchases.purchase-suggestion-card :suggestion="$suggestion" />
                @empty
                    <x-ui.empty-state icon="package-check" title="Sem sugestões de compra" description="Não há recomendações críticas para reposição neste momento." />
                @endforelse
            </div>
        </x-ui.card>
    </div>
</x-layouts.app>
