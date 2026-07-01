<x-layouts.app title="{{ $run->title }}" active="financial">
    <div class="nc-page-stack">
        <x-ui.page-intro
            icon="file-text"
            title="{{ $run->title }}"
            description="Resumo técnico da execução e exportação gerada."
        >
            <x-financial.report-status-badge :status="$run->status" />
            @if ($run->file_path)
                <x-ui.button :href="route('financial.reports.runs.download', $run)" size="sm" icon="download">Baixar exportação</x-ui.button>
            @endif
        </x-ui.page-intro>

        <x-ui.card title="Resumo da execução">
            <pre class="nc-scrollbar max-h-[32rem] overflow-auto rounded-[var(--nc-radius-sm)] border border-slate-200 bg-slate-950 p-4 text-xs leading-6 text-slate-100">{{ json_encode($run->summary_payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
        </x-ui.card>
    </div>
</x-layouts.app>
