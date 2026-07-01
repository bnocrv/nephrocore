<x-layouts.app title="Pedidos de compra" active="inventory">
    <div class="space-y-5">
        <x-ui.page-intro eyebrow="Suprimentos" title="Pedidos de compra" description="Consulte pedidos em andamento, aprovação e recebimento." icon="clipboard-list">
            <x-ui.button :href="route('purchases.orders.create')" icon="plus">Novo pedido</x-ui.button>
        </x-ui.page-intro>

        <div class="grid gap-3">
            @forelse($orders as $order)
                <x-purchases.purchase-order-card :order="$order" />
            @empty
                <x-ui.card>
                    <x-ui.empty-state icon="clipboard-list" title="Nenhum pedido encontrado" description="Os pedidos de compra aparecerão aqui após o cadastro." />
                </x-ui.card>
            @endforelse
        </div>

        {{ $orders->links() }}
    </div>
</x-layouts.app>
