<x-layouts.app title="Execuções de relatórios" active="financial">
    <div class="space-y-5">
        <x-ui.page-intro eyebrow="Relatórios financeiros" title="Execuções de relatórios" description="Histórico de relatórios gerados, downloads, status e trilha de auditoria." icon="bar-chart-3" />

        <div class="grid gap-3">
            @forelse($runs as $run)
                <x-financial.report-download-card :run="$run" />
            @empty
                <x-ui.card>
                    <x-ui.empty-state icon="download" title="Nenhum relatório gerado" description="As execuções aparecerão aqui após a geração de relatórios financeiros." />
                </x-ui.card>
            @endforelse
        </div>

        {{ $runs->links() }}
    </div>
</x-layouts.app>
