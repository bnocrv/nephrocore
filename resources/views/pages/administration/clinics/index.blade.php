<x-layouts.app title="Clínicas" active="administration" :breadcrumbs="[['label'=>'Administração'],['label'=>'Clínicas']]">
    <x-slot:actions><x-ui.button href="{{ route('administration.clinics.create') }}" icon="plus">Nova clínica</x-ui.button></x-slot:actions>
    <div class="space-y-6">
        <x-ui.card padding="p-5">
            <form method="GET" action="{{ route('administration.clinics.index') }}" class="grid gap-4 lg:grid-cols-[1fr_240px_180px_auto] lg:items-end">
                <x-ui.input name="search" label="Busca" :value="$filters['search'] ?? ''" placeholder="Nome, documento ou CNES" />
                <x-ui.select name="organization_id" label="Organização">
                    <option value="">Todas</option>
                    @foreach ($organizations as $organization)
                        <option value="{{ $organization->id }}" @selected((int)($filters['organization_id'] ?? 0) === $organization->id)>{{ $organization->trade_name }}</option>
                    @endforeach
                </x-ui.select>
                <x-ui.select name="status" label="Status"><option value="">Todos</option><option value="active" @selected(($filters['status'] ?? '') === 'active')>Ativas</option><option value="inactive" @selected(($filters['status'] ?? '') === 'inactive')>Inativas</option></x-ui.select>
                <x-ui.button type="submit" icon="search">Filtrar</x-ui.button>
            </form>
        </x-ui.card>

        <x-ui.table :columns="['Clínica', 'Organização', 'Documento/CNES', 'Unidades', 'Status', 'Ações']">
            @forelse ($clinics as $clinic)
                <tr>
                    <td class="px-5 py-4"><div class="font-semibold text-slate-950">{{ $clinic->trade_name }}</div><div class="text-xs text-slate-500">{{ $clinic->legal_name }}</div></td>
                    <td class="px-5 py-4 text-slate-600">{{ $clinic->organization?->trade_name }}</td>
                    <td class="px-5 py-4 text-slate-600">{{ $clinic->document }} @if($clinic->cnes)<span class="text-xs text-slate-400">/ CNES {{ $clinic->cnes }}</span>@endif</td>
                    <td class="px-5 py-4"><x-ui.badge variant="neutral">{{ $clinic->units_count }}</x-ui.badge></td>
                    <td class="px-5 py-4"><x-ui.badge :variant="$clinic->active ? 'success' : 'danger'" dot>{{ $clinic->active ? 'Ativa' : 'Inativa' }}</x-ui.badge></td>
                    <td class="px-5 py-4"><x-ui.button href="{{ route('administration.clinics.edit', $clinic) }}" variant="secondary" size="sm" icon="pencil">Editar</x-ui.button></td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-5 py-12"><x-ui.empty-state icon="building" title="Nenhuma clínica" description="Cadastre clínicas vinculadas às organizações." /></td></tr>
            @endforelse
        </x-ui.table>
        {{ $clinics->links() }}
    </div>
</x-layouts.app>
