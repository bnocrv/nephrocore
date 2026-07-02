<x-layouts.app title="Planos" active="billing">
    <x-slot:actions>
        @can('create', \App\Modules\Billing\Models\InsurancePlan::class)
            <x-ui.button :href="route('billing.insurance-plans.create')" icon="user-plus">Novo plano</x-ui.button>
        @endcan
    </x-slot:actions>

    <div class="space-y-6">
        <x-ui.card title="Busca">
            <form method="GET" class="flex gap-3">
                <x-ui.input name="search" label="Buscar" :value="request('search')" placeholder="Plano ou código" class="flex-1" />
                <div class="flex items-end">
                    <x-ui.button icon="search">Filtrar</x-ui.button>
                </div>
            </form>
        </x-ui.card>

        <x-ui.table :columns="['Operadora', 'Plano', 'Categoria', 'Cobertura', 'Autorização', 'HD', 'Status', 'Ações']">
            @forelse ($plans as $plan)
                <tr>
                    <td class="px-5 py-4">{{ $plan->provider?->trade_name ?: $plan->provider?->legal_name }}</td>
                    <td class="px-5 py-4 font-bold">{{ $plan->name }}</td>
                    <td class="px-5 py-4">{{ $plan->categoryLabel() }}</td>
                    <td class="px-5 py-4">{{ $plan->coverageLabel() }}</td>
                    <td class="px-5 py-4">
                        <x-billing.coverage-badge :enabled="$plan->requires_authorization" />
                    </td>
                    <td class="px-5 py-4">
                        <x-billing.coverage-badge :enabled="$plan->dialysis_coverage" />
                    </td>
                    <td class="px-5 py-4">
                        <x-billing.insurance-status-badge :active="$plan->active" />
                    </td>
                    <td class="px-5 py-4">
                        <x-ui.button size="sm" variant="secondary" :href="route('billing.insurance-plans.show', $plan)">Abrir</x-ui.button>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="p-8">
                        <x-ui.empty-state icon="receipt" title="Sem planos" description="Cadastre planos para vincular aos pacientes." />
                    </td>
                </tr>
            @endforelse
        </x-ui.table>

        {{ $plans->links() }}
    </div>
</x-layouts.app>
