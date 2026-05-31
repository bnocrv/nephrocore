<x-layouts.admin title="Financeiro">
    <section class="mb-6 grid gap-4 md:grid-cols-3">
        <x-ui.stat-card label="Recebiveis abertos" value="R$ {{ number_format((float) $openReceivables, 2, ',', '.') }}" hint="Contas ainda nao baixadas." tone="emerald" />
        <x-ui.stat-card label="Recebiveis vencidos" value="R$ {{ number_format((float) $overdueReceivables, 2, ',', '.') }}" hint="Prioridade de cobranca." tone="red" />
        <x-ui.stat-card label="Glosas recentes" :value="$denials->count()" hint="Itens para recurso." tone="amber" />
    </section>

    <div class="grid gap-5 xl:grid-cols-[1.3fr_0.8fr]">
        <x-ui.card title="Contas a receber">
            <x-ui.table :columns="['Descricao', 'Paciente/Convenio', 'Vencimento', 'Valor', 'Status']">
                @foreach ($receivables as $item)
                    <tr>
                        <td class="px-4 py-3 font-semibold">{{ $item->description }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $item->patient?->display_name ?? $item->healthInsuranceProvider?->name }}</td>
                        <td class="px-4 py-3">{{ $item->due_date?->format('d/m/Y') }}</td>
                        <td class="px-4 py-3">R$ {{ number_format((float) $item->amount, 2, ',', '.') }}</td>
                        <td class="px-4 py-3"><x-ui.badge-status status="info">{{ $item->status }}</x-ui.badge-status></td>
                    </tr>
                @endforeach
            </x-ui.table>
            <div class="mt-4">{{ $receivables->links() }}</div>
        </x-ui.card>

        <div class="space-y-5">
            <x-ui.card title="Contas a pagar">
                <div class="space-y-3">
                    @foreach ($payables as $payable)
                        <div class="rounded-md border border-slate-200 p-3">
                            <p class="font-semibold">{{ $payable->description }}</p>
                            <p class="text-xs text-slate-500">{{ $payable->supplier?->name }} - R$ {{ number_format((float) $payable->amount, 2, ',', '.') }}</p>
                        </div>
                    @endforeach
                </div>
            </x-ui.card>
            <x-ui.card title="Glosas">
                <div class="space-y-3">
                    @foreach ($denials as $denial)
                        <div class="rounded-md bg-red-50 p-3">
                            <p class="font-semibold text-red-950">{{ $denial->reason }}</p>
                            <p class="text-xs text-red-700">R$ {{ number_format((float) $denial->amount, 2, ',', '.') }}</p>
                        </div>
                    @endforeach
                </div>
            </x-ui.card>
        </div>
    </div>
</x-layouts.admin>
