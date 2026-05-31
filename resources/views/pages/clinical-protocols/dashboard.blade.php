<x-layouts.app title="Protocolos clínicos" active="clinical_protocols">
    <div class="space-y-6">
        <header class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase text-slate-500">Governança clínica</p>
                <h1 class="text-2xl font-semibold text-slate-950">Protocolos clínicos automatizados</h1>
                <p class="text-sm text-slate-500">Recomendações auditáveis com aprovação profissional obrigatória.</p>
            </div>
            <div class="flex gap-2">
                <x-ui.button :href="route('clinical-protocols.recommendations')" icon="clipboard-check">Recomendações</x-ui.button>
                <x-ui.button variant="secondary" :href="route('clinical-protocols.executions')" icon="history">Histórico</x-ui.button>
            </div>
        </header>

        <div class="grid gap-4 md:grid-cols-3 xl:grid-cols-6">
            @foreach(['triggered' => 'Disparados', 'pending_approval' => 'Pendentes', 'approved' => 'Aprovados', 'rejected' => 'Rejeitados', 'open_tasks' => 'Tarefas abertas', 'overdue_tasks' => 'Vencidas'] as $key => $label)
                <x-ui.card>
                    <p class="text-xs font-semibold uppercase text-slate-500">{{ $label }}</p>
                    <p class="mt-2 text-2xl font-semibold text-slate-950">{{ $metrics[$key] ?? 0 }}</p>
                </x-ui.card>
            @endforeach
        </div>

        <div class="grid gap-4 lg:grid-cols-[1fr_380px]">
            <x-ui.card title="Execuções recentes">
                <div class="space-y-3">
                    @forelse($recentExecutions as $execution)
                        <div class="rounded-lg border border-slate-200 p-3">
                            <div class="flex justify-between gap-3"><strong class="text-sm">{{ $execution->protocol?->name }}</strong><span class="text-xs text-slate-500">{{ $execution->display_status }}</span></div>
                            <p class="mt-1 text-sm text-slate-600">{{ $execution->patient?->display_name }} · {{ $execution->triggered_at?->format('d/m/Y H:i') }}</p>
                        </div>
                    @empty
                        <p class="text-sm text-slate-500">Sem execuções registradas.</p>
                    @endforelse
                </div>
            </x-ui.card>
            <x-ui.card title="Tarefas clínicas">
                <div class="space-y-3">
                    @forelse($openTasks as $task)
                        <x-clinical-protocols.clinical-task-card :task="$task"/>
                    @empty
                        <p class="text-sm text-slate-500">Sem tarefas abertas.</p>
                    @endforelse
                </div>
            </x-ui.card>
        </div>
    </div>
</x-layouts.app>
