<x-layouts.app title="Competência {{ $competency->reference }}" active="sus">
    <div class="nc-page-stack">
        <x-ui.page-intro
            icon="calendar-check"
            title="Competência {{ $competency->reference }}"
            description="Resumo operacional da produção SUS vinculada a esta competência."
        >
            <x-sus.competency-status-badge :status="$competency->status" />
            @if ($competency->isOpen())
                <form method="post" action="{{ route('sus.competencies.close', $competency) }}">
                    @csrf
                    @method('patch')
                    <x-ui.button type="submit" variant="danger" size="sm" icon="lock">Fechar competência</x-ui.button>
                </form>
            @endif
        </x-ui.page-intro>

        <div class="grid gap-4 md:grid-cols-3">
            <x-sus.production-summary-card title="APACs" :value="$competency->apacs->count()" />
            <x-sus.production-summary-card title="BPAs" :value="$competency->bpas->count()" />
            <x-sus.production-summary-card title="Faturamentos" :value="$competency->billings->count()" />
        </div>
    </div>
</x-layouts.app>
