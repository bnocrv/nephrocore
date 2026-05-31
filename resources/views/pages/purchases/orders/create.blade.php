<x-layouts.app title="Novo pedido de compra" active="inventory">
    <form method="POST" action="{{ route('purchases.orders.store') }}" class="space-y-4 rounded-[var(--nc-radius-md)] border border-slate-200 bg-white p-4">@csrf
        <div class="grid gap-4 lg:grid-cols-2">
            <label class="text-sm font-semibold">Fornecedor<select name="supplier_id" class="mt-1 w-full rounded border-slate-300">@foreach($suppliers as $supplier)<option value="{{ $supplier->id }}">{{ $supplier->legal_name }}</option>@endforeach</select></label>
            <label class="text-sm font-semibold">Prioridade<select name="priority" class="mt-1 w-full rounded border-slate-300">@foreach($priorities as $priority)<option value="{{ $priority->value }}">{{ $priority->label() }}</option>@endforeach</select></label>
            <label class="text-sm font-semibold">Tipo<select name="purchase_type" class="mt-1 w-full rounded border-slate-300">@foreach($types as $type)<option value="{{ $type->value }}">{{ $type->label() }}</option>@endforeach</select></label>
            <label class="text-sm font-semibold">Entrega esperada<input type="date" name="expected_delivery_date" class="mt-1 w-full rounded border-slate-300"></label>
        </div>
        <label class="block text-sm font-semibold">Justificativa<textarea name="justification" class="mt-1 w-full rounded border-slate-300"></textarea></label>
        <div class="rounded bg-slate-50 p-3"><p class="mb-2 text-sm font-bold">Primeiro item</p><div class="grid gap-3 lg:grid-cols-3"><select name="items[0][item_id]" class="rounded border-slate-300">@foreach($items as $item)<option value="{{ $item->id }}">{{ $item->name }}</option>@endforeach</select><input type="number" step="0.001" name="items[0][requested_quantity]" value="1" class="rounded border-slate-300"><input type="number" step="0.0001" name="items[0][unit_price]" value="0" class="rounded border-slate-300"></div></div>
        <button class="rounded-[var(--nc-radius-sm)] bg-slate-950 px-4 py-2 text-sm font-semibold text-white">Criar pedido</button>
    </form>
</x-layouts.app>
