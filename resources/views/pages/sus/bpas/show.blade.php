<x-layouts.app title="BPA {{ $bpa->bpa_number }}" active="sus">
    <div class="nc-page-stack">
        <x-ui.page-intro
            icon="files"
            title="BPA {{ $bpa->bpa_number }}"
            description="Produção consolidada por procedimento."
        />

        <x-ui.table :columns="['Procedimento', 'Nome', 'Quantidade']">
            @forelse ($bpa->items as $item)
                <tr>
                    <td class="font-semibold text-slate-950">{{ $item->procedure_code }}</td>
                    <td class="text-slate-600">{{ $item->procedure_name }}</td>
                    <td class="font-semibold text-slate-800">{{ $item->quantity }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="3">
                        <x-ui.empty-state title="Sem itens consolidados" description="Quando houver produção vinculada, os itens aparecerão aqui." icon="files" />
                    </td>
                </tr>
            @endforelse
        </x-ui.table>
    </div>
</x-layouts.app>
