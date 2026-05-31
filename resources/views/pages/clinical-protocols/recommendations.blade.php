<x-layouts.app title="Recomendações clínicas" active="clinical_protocols">
    <div class="space-y-6">
        <header>
            <h1 class="text-2xl font-semibold text-slate-950">Fila de recomendações</h1>
            <p class="text-sm text-slate-500">Toda ação terapêutica permanece dependente de validação humana.</p>
        </header>
        <div class="space-y-4">
            @forelse($executions as $execution)
                <x-clinical-protocols.clinical-recommendation-card :execution="$execution">
                    @if(auth()->user()->hasPermission('clinical_protocols.approve'))
                        <x-clinical-protocols.clinical-approval-modal :execution="$execution"/>
                    @endif
                </x-clinical-protocols.clinical-recommendation-card>
            @empty
                <x-ui.card><p class="text-sm text-slate-500">Sem recomendações pendentes.</p></x-ui.card>
            @endforelse
        </div>
        {{ $executions->links() }}
    </div>
</x-layouts.app>
