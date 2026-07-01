<x-layouts.app title="Faturamento SUS" active="sus">
    <div class="space-y-5">
        <x-ui.page-intro eyebrow="Receita SUS" title="Faturamento SUS" description="Acompanhe competências, APACs, produção mensal, glosas e fechamento auditável." icon="receipt">
            <x-ui.button :href="route('sus.competencies.index')" icon="calendar-check">Competências</x-ui.button>
            <x-ui.button :href="route('sus.apacs.index')" variant="secondary" icon="file-text">APACs</x-ui.button>
            <x-ui.button :href="route('sus.billings.index')" variant="secondary" icon="receipt">Faturamentos</x-ui.button>
            <x-ui.button :href="route('sus.glosses.index')" variant="secondary" icon="shield-alert">Glosas</x-ui.button>
        </x-ui.page-intro>

        <div class="grid gap-3 md:grid-cols-2 lg:grid-cols-4">
            <x-sus.sus-alert-card title="Competências abertas" :value="$metrics['open_competencies']" />
            <x-sus.sus-alert-card title="Sessões faturadas" :value="$metrics['billed_sessions']" />
            <x-sus.sus-alert-card title="Sessões pendentes" :value="$metrics['pending_sessions']" />
            <x-sus.sus-alert-card title="APACs vencendo" :value="$metrics['expiring_apacs']" />
            <x-sus.sus-alert-card title="Glosas abertas" :value="$metrics['open_glosses']" />
            <x-sus.sus-alert-card title="Produção mensal" :value="$metrics['monthly_production']" />
            <x-sus.sus-alert-card title="Receita SUS estimada" value="R$ {{ number_format($metrics['estimated_revenue'], 2, ',', '.') }}" />
        </div>

        <x-ui.card title="Fila de fechamento SUS" subtitle="Acompanhe APACs, BPA, competências, glosas e faturamentos com validação auditável antes do fechamento.">
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <x-ui.button :href="route('sus.apacs.index')" variant="secondary" icon="file-text">Revisar APACs</x-ui.button>
                <x-ui.button :href="route('sus.bpas.index')" variant="secondary" icon="files">Revisar BPA</x-ui.button>
                <x-ui.button :href="route('sus.billings.index')" variant="secondary" icon="receipt">Faturamentos</x-ui.button>
                <x-ui.button :href="route('sus.glosses.index')" variant="secondary" icon="shield-alert">Glosas</x-ui.button>
            </div>
        </x-ui.card>
    </div>
</x-layouts.app>
