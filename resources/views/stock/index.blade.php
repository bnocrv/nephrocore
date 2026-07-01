<x-layouts.admin title="Estoque">
    <section class="mb-6 grid gap-4 md:grid-cols-3">
        <x-ui.stat-card label="Itens cadastrados" :value="$products->total()" hint="Produtos, materiais e medicamentos." tone="primary" />
        <x-ui.stat-card label="Itens críticos" :value="$criticalCount" hint="Abaixo do estoque mínimo." tone="red" />
        <x-ui.stat-card label="Lotes vencendo" :value="$expiringBatches->count()" hint="Validade nos proximos 45 dias." tone="amber" />
    </section>

    <div class="grid gap-5 xl:grid-cols-[1.4fr_0.9fr]">
        <x-ui.card title="Itens de estoque" subtitle="Controle visual de saldo, minimo e lotes.">
            <x-ui.table :columns="['Item', 'Tipo', 'Saldo', 'Minimo', 'Lotes', 'Status']">
                @foreach ($products as $product)
                    @php $critical = (float) ($product->current_stock ?? 0) <= (float) $product->minimum_stock; @endphp
                    <tr>
                        <td class="px-4 py-3 font-semibold text-slate-950">{{ $product->name }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $product->type }}</td>
                        <td class="px-4 py-3">{{ $product->current_stock ?? 0 }}</td>
                        <td class="px-4 py-3">{{ $product->minimum_stock }}</td>
                        <td class="px-4 py-3">{{ $product->batches_count }}</td>
                        <td class="px-4 py-3"><x-ui.badge-status :status="$critical ? 'warning' : 'active'">{{ $critical ? 'Critico' : 'OK' }}</x-ui.badge-status></td>
                    </tr>
                @endforeach
            </x-ui.table>
            <div class="mt-4">{{ $products->links() }}</div>
        </x-ui.card>

        <div class="space-y-5">
            <x-ui.card title="Vencendo em breve">
                <div class="space-y-3">
                    @forelse ($expiringBatches as $batch)
                        <div class="rounded-md bg-amber-50 p-3">
                            <p class="font-semibold text-amber-950">{{ $batch->product?->name }}</p>
                            <p class="text-xs text-amber-700">Lote {{ $batch->lot_number }} - {{ $batch->expires_at?->format('d/m/Y') }}</p>
                        </div>
                    @empty
                        <p class="text-sm text-slate-500">Nenhum lote em alerta.</p>
                    @endforelse
                </div>
            </x-ui.card>

            <x-ui.card title="Ultimas movimentacoes">
                <div class="space-y-3">
                    @foreach ($movements as $movement)
                        <div class="rounded-md border border-slate-200 p-3">
                            <p class="font-semibold">{{ $movement->product?->name }}</p>
                            <p class="text-xs text-slate-500">{{ $movement->type }} de {{ $movement->quantity }} unidades</p>
                        </div>
                    @endforeach
                </div>
            </x-ui.card>
        </div>
    </div>
</x-layouts.admin>
