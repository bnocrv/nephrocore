<x-layouts.app title="Faturamentos SUS" active="sus">
    <div class="nc-page-stack">
        <x-ui.page-intro
            icon="receipt"
            title="Faturamentos SUS"
            description="Gere e acompanhe faturamentos por competência e tipo de produção."
        />

        <x-ui.card title="Gerar faturamento" subtitle="Selecione a competência e o tipo antes de preparar a remessa.">
            <form method="post" action="{{ route('sus.billings.generate') }}" class="grid gap-3 md:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_auto] md:items-end">
                @csrf

                <x-ui.select label="Competência" name="competency_id">
                    @foreach ($competencies as $competency)
                        <option value="{{ $competency->id }}">{{ $competency->reference }}</option>
                    @endforeach
                </x-ui.select>

                <x-ui.select label="Tipo" name="billing_type">
                    @foreach (\App\Modules\Sus\Enums\SusBillingType::cases() as $type)
                        <option value="{{ $type->value }}">{{ $type->label() }}</option>
                    @endforeach
                </x-ui.select>

                <x-ui.button type="submit" icon="receipt">Gerar</x-ui.button>
            </form>
        </x-ui.card>

        <div class="grid gap-3">
            @forelse ($billings as $billing)
                <a href="{{ route('sus.billings.show', $billing) }}" class="flex flex-col gap-3 rounded-[var(--nc-radius-md)] border border-slate-200 bg-white p-4 text-sm sm:flex-row sm:items-center sm:justify-between">
                    <span>
                        <span class="block font-semibold text-slate-950">{{ $billing->billing_type->label() }}</span>
                        <span class="mt-1 block text-xs text-slate-500">Competência {{ $billing->competency->reference }}</span>
                    </span>
                    <x-sus.billing-status-badge :status="$billing->status" />
                </a>
            @empty
                <x-ui.empty-state title="Nenhum faturamento gerado" description="Gere um faturamento para preparar validação e exportação SUS." icon="receipt" />
            @endforelse
        </div>

        {{ $billings->links() }}
    </div>
</x-layouts.app>
