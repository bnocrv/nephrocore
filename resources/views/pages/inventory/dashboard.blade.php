<x-layouts.app title="Estoque" active="inventory" :breadcrumbs="[['label' => 'Estoque'], ['label' => 'Dashboard']]">
    <div class="space-y-5">
        <x-ui.page-intro eyebrow="Suprimentos" title="Estoque e rastreabilidade" description="Monitore saldo crítico, validade, movimentos recentes, lotes e alertas sanitários." icon="package">
            <x-ui.button :href="route('inventory.items.create')" icon="plus">Novo item</x-ui.button>
            <x-ui.button :href="route('inventory.movements.index')" variant="secondary" icon="route">Movimentos</x-ui.button>
            <x-ui.button :href="route('inventory.alerts.index')" variant="secondary" icon="bell">Alertas</x-ui.button>
        </x-ui.page-intro>

        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4 xl:grid-cols-5">
            @foreach($cards as $card)<x-inventory.stock-card :card="$card" />@endforeach
        </div>
        <div class="grid gap-5 lg:grid-cols-[.9fr_1.1fr]">
            <section class="rounded-[var(--nc-radius-md)] border border-slate-200 bg-white p-4">
                <h2 class="mb-3 text-sm font-semibold uppercase text-slate-900">Alertas</h2>
                <div class="space-y-2">@forelse($alerts as $alert)<x-inventory.inventory-alert-card :alert="$alert" />@empty<p class="text-sm text-slate-500">Sem alertas ativos.</p>@endforelse</div>
            </section>
            <section class="rounded-[var(--nc-radius-md)] border border-slate-200 bg-white p-4">
                <h2 class="mb-3 text-sm font-semibold uppercase text-slate-900">Movimentos recentes</h2>
                <div class="space-y-2">@foreach($recent_movements as $movement)<div class="rounded-[var(--nc-radius-sm)] bg-white p-3 text-sm"><x-inventory.movement-type-badge :type="$movement->movement_type" /> <strong>{{ $movement->item?->name }}</strong> · {{ $movement->quantity }}</div>@endforeach</div>
            </section>
        </div>
    </div>
</x-layouts.app>
