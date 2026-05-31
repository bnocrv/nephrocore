<x-layouts.app title="Alertas de validade" active="inventory" :breadcrumbs="[['label' => 'Estoque'], ['label' => 'Safety'], ['label' => 'Validade']]">
    <div class="space-y-2">@forelse($alerts as $alert)<div class="rounded border border-slate-200 bg-white p-3 text-sm"><x-inventory.expiration-alert-badge :level="$alert->alert_level" /> <strong>{{ $alert->item?->name }}</strong> · lote {{ $alert->batch?->batch_number }} · {{ $alert->days_until_expiration }} dia(s)</div>@empty<p class="text-sm text-slate-500">Sem alertas.</p>@endforelse</div>{{ $alerts->links() }}
</x-layouts.app>
