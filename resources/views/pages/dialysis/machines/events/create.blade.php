<x-layouts.app title="Novo evento técnico" active="dialysis">
    <form method="POST" action="{{ route('dialysis.machines.events.store', $machine) }}" class="space-y-6">
        @csrf
        <header><h1 class="text-2xl font-semibold text-slate-950">Registrar evento técnico</h1><p class="text-sm text-slate-500">{{ $machine->display_name }}</p></header>
        <x-ui.card title="Evento">
            <div class="grid gap-4 md:grid-cols-2">
                <x-ui.select name="event_type" label="Tipo">@foreach($types as $type)<option value="{{ $type->value }}">{{ $type->label() }}</option>@endforeach</x-ui.select>
                <x-ui.select name="severity" label="Severidade">@foreach($severities as $severity)<option value="{{ $severity->value }}">{{ $severity->label() }}</option>@endforeach</x-ui.select>
                <x-ui.input name="title" label="Título" required/>
                <x-ui.input name="occurred_at" type="datetime-local" label="Ocorrido em"/>
                <x-ui.input name="vendor_name" label="Fornecedor"/>
                <x-ui.input name="service_order_number" label="Ordem de serviço"/>
                <x-ui.input name="cost" type="number" step="0.01" label="Custo"/>
                <x-ui.input name="next_due_at" type="datetime-local" label="Próximo vencimento"/>
                <div class="md:col-span-2"><label class="text-sm font-semibold text-slate-700">Descrição</label><textarea name="description" class="mt-1.5 min-h-32 w-full rounded-[var(--nc-radius-sm)] border border-slate-200 p-3 text-sm"></textarea></div>
            </div>
        </x-ui.card>
        <div class="flex justify-end gap-2"><x-ui.button :href="route('dialysis.machines.show', $machine)" variant="secondary">Cancelar</x-ui.button><x-ui.button icon="save">Registrar</x-ui.button></div>
    </form>
</x-layouts.app>
