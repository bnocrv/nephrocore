<x-layouts.app title="Receber pedido {{ $order->order_number }}" active="inventory">
    <x-ui.card title="Documento de recebimento" subtitle="Conferência fiscal e física dos itens do pedido.">
        <form method="POST" action="{{ route('purchases.orders.receipts.store', $order) }}" class="space-y-5">
            @csrf

            <div class="grid gap-4 lg:grid-cols-3">
                <x-ui.input name="document_number" label="Documento" />
                <x-ui.input name="document_date" type="date" label="Data do documento" />
                <x-ui.select name="document_type" label="Tipo">
                    <option value="invoice">Nota fiscal</option>
                    <option value="delivery_note">Romaneio</option>
                    <option value="receipt">Recibo</option>
                    <option value="other">Outro</option>
                </x-ui.select>
            </div>

            <div class="space-y-3">
                @foreach($order->items as $item)
                    <section class="rounded-[var(--nc-radius-sm)] border border-slate-200 bg-slate-50 p-4">
                        <input type="hidden" name="items[{{ $loop->index }}][purchase_order_item_id]" value="{{ $item->id }}">

                        <div class="grid gap-4 lg:grid-cols-5">
                            <div>
                                <p class="text-sm font-semibold text-slate-800">{{ $item->item?->name }}</p>
                                <p class="mt-1 text-xs text-slate-500">Item do pedido</p>
                            </div>

                            <x-ui.input
                                name="items[{{ $loop->index }}][received_quantity]"
                                type="number"
                                label="Quantidade recebida"
                                value="{{ max(0, (float) ($item->approved_quantity ?? $item->requested_quantity) - (float) $item->received_quantity) }}"
                                step="0.001"
                                min="0"
                            />
                            <x-ui.input name="items[{{ $loop->index }}][batch_number]" label="Lote" />
                            <x-ui.input name="items[{{ $loop->index }}][expiration_date]" type="date" label="Validade" />
                            <x-ui.input name="items[{{ $loop->index }}][unit_cost]" type="number" label="Custo unitário" value="{{ $item->unit_price }}" step="0.0001" min="0" />
                        </div>
                    </section>
                @endforeach
            </div>

            <div class="flex justify-end">
                <x-ui.button type="submit">Lançar recebimento</x-ui.button>
            </div>
        </form>
    </x-ui.card>
</x-layouts.app>
