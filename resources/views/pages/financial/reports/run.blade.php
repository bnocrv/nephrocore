<x-layouts.app title="Gerar relatório estratégico" active="financial">
    <div class="grid gap-5 lg:grid-cols-[minmax(0,0.8fr)_minmax(0,1fr)]">
        <x-ui.page-intro
            icon="bar-chart-3"
            title="Nova execução"
            description="Escolha o relatório, competência e formato de exportação."
        />

        <x-ui.card title="Parâmetros">
            <form method="post" action="{{ route('financial.reports.run.store') }}" class="space-y-4">
                @csrf

                <x-ui.select label="Tipo" name="report_type">
                    @foreach ($types as $type)
                        <option value="{{ $type->value }}">{{ $type->label() }}</option>
                    @endforeach
                </x-ui.select>

                <div class="grid gap-4 sm:grid-cols-2">
                    <x-ui.input label="Mês" name="month" type="number" min="1" max="12" :value="now()->month" />
                    <x-ui.input label="Ano" name="year" type="number" :value="now()->year" />
                </div>

                <x-ui.select label="Exportação" name="format">
                    <option value="html">HTML visual</option>
                    <option value="csv">CSV funcional</option>
                    <option value="pdf_prepared">PDF</option>
                </x-ui.select>

                <x-ui.button type="submit" icon="plus">Gerar nova execução</x-ui.button>
            </form>
        </x-ui.card>
    </div>
</x-layouts.app>
