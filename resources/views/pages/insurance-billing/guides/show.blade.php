<x-layouts.app title="Guia {{ $guide->guide_number }}" active="insurance-billing">
    <div class="space-y-5">
        <x-ui.card title="Resumo da guia">
            <dl class="grid gap-4 text-sm md:grid-cols-3">
                <div>
                    <dt class="font-semibold text-slate-600">Paciente</dt>
                    <dd class="mt-1 text-slate-950">{{ $guide->patient->display_name }}</dd>
                </div>
                <div>
                    <dt class="font-semibold text-slate-600">Status</dt>
                    <dd class="mt-1 text-slate-950">{{ $guide->status->label() }}</dd>
                </div>
                <div>
                    <dt class="font-semibold text-slate-600">Total</dt>
                    <dd class="mt-1 text-slate-950">R$ {{ number_format((float) $guide->total_amount, 2, ',', '.') }}</dd>
                </div>
            </dl>
        </x-ui.card>

        <x-ui.card title="Adicionar item">
            <form method="post" action="{{ route('insurance-billing.guides.items.store', $guide) }}" class="space-y-5">
                @csrf

                <div class="grid gap-4 lg:grid-cols-4">
                    <x-ui.input name="procedure_code" label="Código" />
                    <x-ui.input name="procedure_name" label="Procedimento" />
                    <x-ui.input name="quantity" type="number" label="Quantidade" value="1" min="1" step="1" />
                    <x-ui.input name="unit_amount" type="number" label="Valor unitário" value="0" min="0" step="0.01" />
                </div>

                <div class="flex justify-end">
                    <x-ui.button type="submit">Adicionar item</x-ui.button>
                </div>
            </form>
        </x-ui.card>
    </div>
</x-layouts.app>
