<x-layouts.app title="Lote {{ $batch->batch_number }}" active="insurance-billing">
    <div class="space-y-4">
        <div class="flex flex-wrap items-center gap-2">
            <form method="post" action="{{ route('insurance-billing.batches.validate', $batch) }}">
                @csrf
                @method('patch')
                <x-ui.button variant="secondary" icon="check-circle">Validar</x-ui.button>
            </form>
            <form method="post" action="{{ route('insurance-billing.batches.export', $batch) }}">
                @csrf
                @method('patch')
                <x-ui.button icon="file-down">Gerar exportação</x-ui.button>
            </form>
            <form method="post" action="{{ route('insurance-billing.batches.submit', $batch) }}">
                @csrf
                @method('patch')
                <x-ui.button variant="secondary" icon="send">Marcar enviado</x-ui.button>
            </form>
            <form method="post" action="{{ route('insurance-billing.batches.cancel', $batch) }}" class="flex gap-2">
                @csrf
                @method('patch')
                <input name="reason" placeholder="Motivo" class="rounded-[var(--nc-radius-sm)] border border-slate-200 px-3 text-sm">
                <x-ui.button variant="danger" icon="ban">Cancelar</x-ui.button>
            </form>
        </div>

        <div class="grid gap-3 md:grid-cols-3">
            <x-ui.stat-card label="Guias" :value="$batch->guides->count()" icon="file-text" />
            <x-ui.stat-card label="Valor total" value="R$ {{ number_format((float) $batch->total_amount, 2, ',', '.') }}" icon="receipt" />
            <x-ui.stat-card label="Status" :value="$batch->status?->label() ?? $batch->status" icon="activity" />
        </div>
    </div>
</x-layouts.app>
