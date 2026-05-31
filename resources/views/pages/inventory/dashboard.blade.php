<x-layouts.app title="Estoque Enterprise" active="inventory" :breadcrumbs="[['label' => 'Estoque'], ['label' => 'Dashboard']]">
    <x-slot:actions><a href="{{ route('inventory.items.create') }}" class="rounded-[var(--nc-radius-sm)] bg-slate-950 px-3 py-2 text-sm font-semibold text-white">Novo item</a></x-slot:actions>
    <div class="space-y-5">
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4 xl:grid-cols-5">
            @foreach($cards as $card)<x-inventory.stock-card :card="$card" />@endforeach
        </div>
        <div class="grid gap-5 lg:grid-cols-[.9fr_1.1fr]">
            <section class="rounded-[var(--nc-radius-md)] border border-slate-200 bg-slate-50 p-4">
                <h2 class="mb-3 text-sm font-bold text-slate-950">Alertas</h2>
                <div class="space-y-2">@forelse($alerts as $alert)<x-inventory.inventory-alert-card :alert="$alert" />@empty<p class="text-sm text-slate-500">Sem alertas ativos.</p>@endforelse</div>
            </section>
            <section class="rounded-[var(--nc-radius-md)] border border-slate-200 bg-slate-50 p-4">
                <h2 class="mb-3 text-sm font-bold text-slate-950">Movimentos recentes</h2>
                <div class="space-y-2">@foreach($recent_movements as $movement)<div class="rounded-[var(--nc-radius-sm)] bg-white p-3 text-sm"><x-inventory.movement-type-badge :type="$movement->movement_type" /> <strong>{{ $movement->item?->name }}</strong> · {{ $movement->quantity }}</div>@endforeach</div>
            </section>
        </div>
    </div>
</x-layouts.app>
