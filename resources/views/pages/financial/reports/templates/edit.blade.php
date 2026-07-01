<x-layouts.app title="Editar template financeiro" active="financial">
    <div class="grid gap-5 lg:grid-cols-[minmax(0,0.8fr)_minmax(0,1fr)]">
        <x-ui.page-intro
            icon="files"
            title="Editar template"
            description="Ajuste nome, tipo e descrição do modelo financeiro."
        />

        @include('pages.financial.reports.templates.form', ['action' => route('financial.reports.templates.update', $template), 'method' => 'put'])
    </div>
</x-layouts.app>
