<x-layouts.app title="Organizações" active="administration" :breadcrumbs="[['label'=>'Administração'],['label'=>'Organizações']]">
    <x-slot:actions>
        <div class="flex gap-2">
            <x-ui.button href="{{ route('administration.clinics.index') }}" variant="secondary" icon="building-2">Clínicas</x-ui.button>
            <x-ui.button href="{{ route('administration.units.index') }}" variant="secondary" icon="map-pin">Unidades</x-ui.button>
            @can('create', \App\Modules\Administration\Models\Organization::class)
                <x-ui.button href="{{ route('administration.organizations.create') }}" icon="plus">Nova organização</x-ui.button>
            @endcan
        </div>
    </x-slot:actions>

    <div class="space-y-6">
        <x-ui.card padding="p-5">
            <form method="GET" action="{{ route('administration.organizations.index') }}" class="grid gap-4 md:grid-cols-[1fr_180px_auto] md:items-end">
                <x-ui.input name="search" label="Busca" :value="$filters['search'] ?? ''" placeholder="Razão social, nome fantasia ou documento" />
                <x-ui.select name="status" label="Status">
                    <option value="">Todos</option>
                    <option value="active" @selected(($filters['status'] ?? '') === 'active')>Ativas</option>
                    <option value="inactive" @selected(($filters['status'] ?? '') === 'inactive')>Inativas</option>
                </x-ui.select>
                <x-ui.button type="submit" icon="search">Filtrar</x-ui.button>
            </form>
        </x-ui.card>

        <x-ui.table :columns="['Organização', 'Documento', 'Clínicas', 'Unidades', 'Status', 'Ações']">
            @forelse ($organizations as $organization)
                <tr>
                    <td class="px-5 py-4">
                        <div class="font-semibold text-slate-950">{{ $organization->trade_name }}</div>
                        <div class="text-xs text-slate-500">{{ $organization->legal_name }}</div>
                    </td>
                    <td class="px-5 py-4 text-slate-600">{{ $organization->document }}</td>
                    <td class="px-5 py-4"><x-ui.badge variant="neutral">{{ $organization->clinics_count }}</x-ui.badge></td>
                    <td class="px-5 py-4"><x-ui.badge variant="neutral">{{ $organization->units_count }}</x-ui.badge></td>
                    <td class="px-5 py-4"><x-ui.badge :variant="$organization->active ? 'success' : 'danger'" dot>{{ $organization->active ? 'Ativa' : 'Inativa' }}</x-ui.badge></td>
                    <td class="px-5 py-4">
                        @can('update', $organization)
                            <x-ui.button href="{{ route('administration.organizations.edit', $organization) }}" variant="secondary" size="sm" icon="pencil">Editar</x-ui.button>
                        @endcan
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-5 py-12"><x-ui.empty-state icon="building-2" title="Nenhuma organização" description="Cadastre a estrutura mantenedora antes de clínicas e unidades." /></td></tr>
            @endforelse
        </x-ui.table>

        {{ $organizations->links() }}
    </div>
</x-layouts.app>
