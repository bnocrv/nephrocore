<x-layouts.app title="Alertas de recall" active="inventory" :breadcrumbs="[['label' => 'Estoque'], ['label' => 'Safety'], ['label' => 'Recall']]">
    <div class="space-y-2">@forelse($alerts as $alert)<x-inventory.recall-alert-card :alert="$alert" />@empty<p class="text-sm text-slate-500">Sem alertas de recall.</p>@endforelse</div>{{ $alerts->links() }}
</x-layouts.app>
