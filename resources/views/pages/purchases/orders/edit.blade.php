<x-layouts.app title="Editar pedido {{ $order->order_number }}" active="inventory">
    <form method="POST" action="{{ route('purchases.orders.update', $order) }}" class="space-y-4 rounded-[var(--nc-radius-md)] border border-slate-200 bg-white p-4">@csrf @method('PUT')
        <div class="grid gap-4 lg:grid-cols-2"><label class="text-sm font-semibold">Prioridade<select name="priority" class="mt-1 w-full rounded border-slate-300">@foreach($priorities as $priority)<option value="{{ $priority->value }}" @selected($order->priority === $priority)>{{ $priority->label() }}</option>@endforeach</select></label><label class="text-sm font-semibold">Tipo<select name="purchase_type" class="mt-1 w-full rounded border-slate-300">@foreach($types as $type)<option value="{{ $type->value }}" @selected($order->purchase_type === $type)>{{ $type->label() }}</option>@endforeach</select></label></div>
        <label class="block text-sm font-semibold">Justificativa<textarea name="justification" class="mt-1 w-full rounded border-slate-300">{{ $order->justification }}</textarea></label>
        <button class="rounded-[var(--nc-radius-sm)] bg-slate-950 px-4 py-2 text-sm font-semibold text-white">Salvar</button>
    </form>
</x-layouts.app>
