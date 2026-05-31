<x-layouts.app title="Segurança sanitária do estoque" active="inventory" :breadcrumbs="[['label' => 'Estoque'], ['label' => 'Safety']]">
    <div class="space-y-5">
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">@foreach($cards as $card)<x-inventory.stock-card :card="$card" />@endforeach</div>
        <div class="grid gap-5 lg:grid-cols-2">
            <section class="rounded-[var(--nc-radius-md)] border border-slate-200 bg-slate-50 p-4"><h2 class="mb-3 text-sm font-bold">Validade</h2><div class="space-y-2">@forelse($expiration_alerts as $alert)<div class="rounded bg-white p-3 text-sm"><x-inventory.expiration-alert-badge :level="$alert->alert_level" /> <strong>{{ $alert->item?->name }}</strong> lote {{ $alert->batch?->batch_number }} vence {{ $alert->expiration_date?->format('d/m/Y') }}</div>@empty<p class="text-sm text-slate-500">Sem alertas de validade.</p>@endforelse</div></section>
            <section class="rounded-[var(--nc-radius-md)] border border-slate-200 bg-slate-50 p-4"><h2 class="mb-3 text-sm font-bold">Recall e bloqueios</h2><div class="space-y-2">@forelse($recall_alerts as $alert)<x-inventory.recall-alert-card :alert="$alert" />@empty<p class="text-sm text-slate-500">Sem alertas de recall.</p>@endforelse</div></section>
        </div>
    </div>
</x-layouts.app>
