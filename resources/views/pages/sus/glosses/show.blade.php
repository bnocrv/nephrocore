<x-layouts.app title="Glosa SUS #{{ $gloss->id }}" active="sus">
    <div class="grid gap-5 lg:grid-cols-[minmax(0,0.8fr)_minmax(0,1fr)]">
        <x-ui.page-intro
            icon="alert-triangle"
            title="Glosa SUS #{{ $gloss->id }}"
            description="Analise a pendência e registre a resolução auditável."
        >
            <x-sus.gloss-severity-badge :severity="$gloss->severity" />
        </x-ui.page-intro>

        <x-ui.card title="Tratativa da glosa">
            <div class="nc-prose rounded-[var(--nc-radius-sm)] border border-slate-200 bg-slate-50 p-4">
                {{ $gloss->reason }}
            </div>

            <form method="post" action="{{ route('sus.glosses.resolve', $gloss) }}" class="mt-4 space-y-4">
                @csrf
                @method('patch')

                <x-ui.textarea name="resolution" label="Resolução auditável" placeholder="Descreva a análise, evidência e conclusão." />
                <x-ui.button type="submit" icon="check">Resolver glosa</x-ui.button>
            </form>
        </x-ui.card>
    </div>
</x-layouts.app>
