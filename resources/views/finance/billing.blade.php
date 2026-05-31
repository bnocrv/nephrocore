<x-layouts.admin title="Faturamento">
    <section class="mb-6 grid gap-4 md:grid-cols-3">
        <x-ui.stat-card label="Guias abertas" :value="$guidesOpen" hint="Aguardando fechamento." tone="blue" />
        <x-ui.stat-card label="Pendente" value="R$ {{ number_format((float) $pendingAmount, 2, ',', '.') }}" hint="Itens a cobrar." tone="emerald" />
        <x-ui.stat-card label="Glosado" value="R$ {{ number_format((float) $deniedAmount, 2, ',', '.') }}" hint="Valor sob tratativa." tone="red" />
    </section>

    <x-ui.card title="Itens faturados">
        <x-ui.table :columns="['Paciente', 'Procedimento', 'Competencia', 'Valor', 'Status', 'Glosas']">
            @foreach ($billings as $billing)
                <tr>
                    <td class="px-4 py-3 font-semibold">{{ $billing->guide?->patient?->display_name ?? '-' }}</td>
                    <td class="px-4 py-3 text-slate-600">{{ $billing->procedure?->name ?? $billing->description }}</td>
                    <td class="px-4 py-3">{{ $billing->competence_date?->format('m/Y') }}</td>
                    <td class="px-4 py-3">R$ {{ number_format((float) $billing->amount, 2, ',', '.') }}</td>
                    <td class="px-4 py-3"><x-ui.badge-status status="info">{{ $billing->status }}</x-ui.badge-status></td>
                    <td class="px-4 py-3">{{ $billing->denials->count() }}</td>
                </tr>
            @endforeach
        </x-ui.table>
        <div class="mt-4">{{ $billings->links() }}</div>
    </x-ui.card>
</x-layouts.admin>
