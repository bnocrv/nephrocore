<x-layouts.app title="Templates de relatórios" active="financial">
    <x-slot:actions>
        <x-ui.button :href="route('financial.reports.templates.create')" icon="plus">Novo template</x-ui.button>
    </x-slot:actions>

    <div class="nc-page-stack">
        <x-ui.page-intro
            icon="files"
            title="Templates financeiros"
            description="Modelos reutilizáveis para relatórios estratégicos e exportações recorrentes."
        />

        <div class="grid gap-3">
            @forelse ($templates as $template)
                <a href="{{ route('financial.reports.templates.show', $template) }}" class="rounded-[var(--nc-radius-md)] border border-slate-200 bg-white p-4">
                    <x-financial.report-type-badge :type="$template->report_type" />
                    <p class="mt-3 font-semibold text-slate-950">{{ $template->name }}</p>
                    <p class="mt-1 text-xs text-slate-500">{{ $template->code }}</p>
                </a>
            @empty
                <x-ui.empty-state title="Nenhum template cadastrado" description="Crie templates para acelerar relatórios recorrentes." icon="files" />
            @endforelse
        </div>

        {{ $templates->links() }}
    </div>
</x-layouts.app>
