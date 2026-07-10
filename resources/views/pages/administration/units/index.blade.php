<x-layouts.app title="Unidades" active="administration" :breadcrumbs="[['label'=>'Administração'],['label'=>'Unidades']]">
    <x-slot:actions><x-ui.button href="{{ route('administration.units.create') }}" icon="plus">Nova unidade</x-ui.button></x-slot:actions>
    <div class="space-y-6">
        <x-ui.card padding="p-5">
            <form method="GET" action="{{ route('administration.units.index') }}" class="grid gap-4 xl:grid-cols-[1fr_220px_220px_160px_auto] xl:items-end">
                <x-ui.input name="search" label="Busca" :value="$filters['search'] ?? ''" placeholder="Nome, código, documento ou cidade" />
                <x-ui.select name="organization_id" label="Organização">
                    <option value="">Todas</option>
                    @foreach ($organizations as $organization)
                        <option value="{{ $organization->id }}" @selected((int)($filters['organization_id'] ?? 0) === $organization->id)>{{ $organization->trade_name }}</option>
                    @endforeach
                </x-ui.select>
                <x-ui.select name="clinic_id" label="Clínica">
                    <option value="">Todas</option>
                    @foreach ($clinics as $clinic)
                        <option value="{{ $clinic->id }}" @selected((int)($filters['clinic_id'] ?? 0) === $clinic->id)>{{ $clinic->trade_name }}</option>
                    @endforeach
                </x-ui.select>
                <x-ui.select name="status" label="Status"><option value="">Todos</option><option value="active" @selected(($filters['status'] ?? '') === 'active')>Ativas</option><option value="inactive" @selected(($filters['status'] ?? '') === 'inactive')>Inativas</option></x-ui.select>
                <x-ui.button type="submit" icon="search">Filtrar</x-ui.button>
            </form>
        </x-ui.card>

        <x-ui.table :columns="['Unidade', 'Clínica', 'Cidade/UF', 'Usuários', 'Status', 'Ações']">
            @forelse ($units as $unit)
                <tr>
                    <td class="px-5 py-4">
                        <div class="font-semibold text-slate-950">{{ $unit->name }}</div>
                        <div class="text-xs text-slate-500">{{ $unit->code }} @if($unit->is_main) · matriz @endif</div>
                    </td>
                    <td class="px-5 py-4 text-slate-600">{{ $unit->clinic?->trade_name }}</td>
                    <td class="px-5 py-4 text-slate-600">{{ $unit->address_city ?: 'Cidade não informada' }}{{ $unit->address_state ? '/'.$unit->address_state : '' }}</td>
                    <td class="px-5 py-4"><x-ui.badge variant="neutral">{{ $unit->users_count }}</x-ui.badge></td>
                    <td class="px-5 py-4"><x-ui.badge :variant="$unit->active ? 'success' : 'danger'" dot>{{ $unit->active ? 'Ativa' : 'Inativa' }}</x-ui.badge></td>
                    <td class="px-5 py-4"><x-ui.button href="{{ route('administration.units.edit', $unit) }}" variant="secondary" size="sm" icon="pencil">Editar</x-ui.button></td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-5 py-12"><x-ui.empty-state icon="map-pin" title="Nenhuma unidade" description="Cadastre unidades para isolar pacientes, estoque, financeiro e operação." /></td></tr>
            @endforelse
        </x-ui.table>
        {{ $units->links() }}
    </div>
</x-layouts.app>
