<x-layouts.app title="Histórico de protocolos" active="clinical_protocols">
    <div class="space-y-6">
        <header>
            <h1 class="text-2xl font-semibold text-slate-950">Execuções de protocolos</h1>
            <p class="text-sm text-slate-500">Histórico de avaliações, decisões e responsáveis.</p>
        </header>
        <x-ui.card>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead><tr class="text-left text-xs uppercase text-slate-500"><th class="py-2">Protocolo</th><th>Paciente</th><th>Data</th><th>Decisão</th><th>Responsável</th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($executions as $execution)
                            <tr>
                                <td class="py-3 font-medium text-slate-950">{{ $execution->protocol?->name }}</td>
                                <td>{{ $execution->patient?->display_name }}</td>
                                <td>{{ $execution->triggered_at?->format('d/m/Y H:i') }}</td>
                                <td>{{ $execution->display_status }}</td>
                                <td>{{ $execution->approvedBy?->full_name ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-ui.card>
        {{ $executions->links() }}
    </div>
</x-layouts.app>
