<x-layouts.app title="{{ $template->name }}" active="financial">
    <div class="grid gap-5 lg:grid-cols-[minmax(0,0.8fr)_minmax(0,1fr)]">
        <x-ui.page-intro
            icon="file-text"
            title="{{ $template->name }}"
            description="Template de relatório financeiro estratégico."
        >
            <x-financial.report-type-badge :type="$template->report_type" />
        </x-ui.page-intro>

        <x-ui.card title="Descrição">
            <p class="text-sm leading-6 text-slate-600">{{ $template->description ?: 'Sem descrição cadastrada.' }}</p>
            <div class="mt-5">
                <x-ui.button :href="route('financial.reports.templates.edit', $template)" variant="secondary" icon="pencil">Editar</x-ui.button>
            </div>
        </x-ui.card>
    </div>
</x-layouts.app>
