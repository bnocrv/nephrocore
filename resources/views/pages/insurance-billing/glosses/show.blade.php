<x-layouts.app title="Glosa #{{ $gloss->id }}" active="insurance-billing">
    <div class="grid gap-5 lg:grid-cols-[minmax(0,0.8fr)_minmax(0,1fr)]">
        <x-ui.page-intro
            icon="alert-triangle"
            title="Glosa #{{ $gloss->id }}"
            description="Prepare recurso com justificativa clara para auditoria e conciliação."
        />

        <x-ui.card title="Recurso da glosa">
            <div class="nc-prose rounded-[var(--nc-radius-sm)] border border-slate-200 bg-slate-50 p-4">
                {{ $gloss->reason }}
            </div>

            <form method="post" action="{{ route('insurance-billing.glosses.appeals.store', $gloss) }}" class="mt-4 space-y-4">
                @csrf

                <x-ui.textarea name="appeal_reason" label="Justificativa do recurso" placeholder="Descreva a contestação, evidências e documentos associados." />
                <x-ui.button type="submit" icon="send">Criar recurso</x-ui.button>
            </form>
        </x-ui.card>
    </div>
</x-layouts.app>
