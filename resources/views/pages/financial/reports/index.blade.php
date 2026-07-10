<x-layouts.app title="Relatórios financeiros estratégicos" active="financial">
    <x-slot:actions>
        <x-ui.button :href="route('financial.reports.run')" icon="plus">Gerar relatório</x-ui.button>
        <x-ui.button :href="route('financial.reports.templates.index')" variant="secondary" icon="files">Templates</x-ui.button>
        <x-ui.button :href="route('financial.strategic-dashboard')" variant="secondary" icon="bar-chart-3">Dashboard</x-ui.button>
    </x-slot:actions>

    <div class="nc-page-stack">
        <x-ui.page-intro
            icon="bar-chart-3"
            title="Relatórios estratégicos"
            description="Gere análises por competência, preserve histórico e baixe exportações gerenciais."
        />

        <div class="grid gap-3 md:grid-cols-3">
            @foreach ($types as $type)
                <x-ui.card>
                    <x-financial.report-type-badge :type="$type" />
                    <p class="mt-3 text-sm leading-6 text-slate-500">Análise por competência com execução histórica preservada.</p>
                </x-ui.card>
            @endforeach
        </div>

        <x-ui.card title="Últimas execuções">
            <div class="grid gap-3">
                @forelse ($runs as $run)
                    <x-financial.report-download-card :run="$run" />
                @empty
                    <x-ui.empty-state title="Sem execuções recentes" description="Gere o primeiro relatório estratégico para acompanhar resultados." icon="bar-chart-3" />
                @endforelse
            </div>
        </x-ui.card>
    </div>
</x-layouts.app>
