<x-layouts.admin :title="$pluralTitle">
    <x-slot:actions>
        <x-ui.button :href="route($routeName.'.create')">Novo cadastro</x-ui.button>
    </x-slot:actions>

    <x-ui.card class="mb-5">
        <form method="GET" class="grid gap-3 md:grid-cols-[1fr_180px_auto]">
            <x-ui.input name="search" label="Busca" :value="$search" placeholder="Buscar por texto" />
            <x-ui.select name="status" label="Status">
                <option value="">Todos</option>
                <option value="active" @selected($status === 'active')>Ativos</option>
                <option value="inactive" @selected($status === 'inactive')>Inativos</option>
            </x-ui.select>
            <div class="flex items-end">
                <x-ui.button class="w-full">Filtrar</x-ui.button>
            </div>
        </form>
    </x-ui.card>

    <x-ui.table :columns="[...array_values($columns), 'Acoes']">
        @forelse ($records as $record)
            <tr class="hover:bg-slate-50">
                @foreach ($columns as $field => $label)
                    <td class="px-4 py-3 text-slate-700">
                        @if ($field === 'is_active')
                            @if ($record->is_active)
                                <x-ui.badge-status status="active">Ativo</x-ui.badge-status>
                            @else
                                <x-ui.badge-status status="inactive">Inativo</x-ui.badge-status>
                            @endif
                        @else
                            @php $value = data_get($record, $field); @endphp
                            @if ($value instanceof \Illuminate\Support\Carbon)
                                {{ $value->format('d/m/Y') }}
                            @else
                                {{ filled($value) ? $value : '-' }}
                            @endif
                        @endif
                    </td>
                @endforeach
                <td class="px-4 py-3">
                    <div class="flex justify-end gap-2">
                        <x-ui.button variant="secondary" :href="route($routeName.'.show', $record)" class="px-3 py-1.5">Ver</x-ui.button>
                        <x-ui.button variant="secondary" :href="route($routeName.'.edit', $record)" class="px-3 py-1.5">Editar</x-ui.button>
                        <form method="POST" action="{{ route($routeName.'.destroy', $record) }}" onsubmit="return confirm('Remover este cadastro?');">
                            @csrf
                            @method('DELETE')
                            <x-ui.button variant="danger" class="px-3 py-1.5">Excluir</x-ui.button>
                        </form>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="{{ count($columns) + 1 }}" class="px-4 py-10 text-center text-slate-500">Nenhum registro encontrado.</td>
            </tr>
        @endforelse
    </x-ui.table>

    <div class="mt-4">{{ $records->links() }}</div>
</x-layouts.admin>
