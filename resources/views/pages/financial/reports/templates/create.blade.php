<x-layouts.app title="Novo template financeiro" active="financial">
    <div class="grid gap-5 lg:grid-cols-[minmax(0,0.8fr)_minmax(0,1fr)]">
        <x-ui.page-intro
            icon="files"
            title="Novo template"
            description="Crie um modelo reutilizável para relatórios financeiros recorrentes."
        />

        @include('pages.financial.reports.templates.form', ['action' => route('financial.reports.templates.store'), 'method' => 'post', 'template' => null])
    </div>
</x-layouts.app>
