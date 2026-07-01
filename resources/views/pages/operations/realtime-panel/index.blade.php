<x-layouts.app title="Painel operacional em tempo real" active="operations" :breadcrumbs="[['label' => 'Operação'], ['label' => 'Painel real-time']]">
    <x-slot:actions>
        <x-operations.live-refresh-indicator :updated-at="$payload['last_updated_at']" />
        <button type="button" class="inline-flex h-10 items-center gap-2 rounded-[var(--nc-radius-sm)] bg-[var(--nc-primary)] px-3 py-2 text-sm font-semibold text-white shadow-[var(--nc-shadow-xs)] hover:bg-[var(--nc-primary-strong)]" data-refresh-now>
            <x-ui.icon name="refresh-cw" size="16" /> Atualizar
        </button>
    </x-slot:actions>

    <div data-operations-panel data-url="{{ route('operations.realtime-panel.data') }}" data-refresh-seconds="{{ $payload['settings']['refresh_seconds'] ?? 30 }}" class="space-y-5">
        <div class="nc-card flex flex-col gap-3 p-4 lg:flex-row lg:items-center lg:justify-between">
            <div>
                <p class="text-sm font-semibold text-slate-500">{{ $payload['unit']['name'] }}</p>
                <p class="mt-1 text-base text-slate-700">{{ $payload['status']['description'] }}</p>
            </div>
            <x-operations.operational-status-badge :status="$payload['status']" />
        </div>

        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-5" data-kpi-grid>
            @foreach($payload['kpis'] as $item)
                <x-operations.realtime-kpi-card :item="$item" />
            @endforeach
        </div>

        <div class="grid gap-5 xl:grid-cols-[1.1fr_.9fr]">
            <div class="space-y-5">
                <x-operations.operation-section-card title="Fluxo assistencial" icon="workflow">
                    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3" data-flow-list>
                        @foreach($payload['flow'] as $item)
                            <x-operations.operational-flow-card :item="$item" />
                        @endforeach
                    </div>
                </x-operations.operation-section-card>

                <x-operations.operation-section-card title="Sessões HD e consultas" icon="activity">
                    <div class="grid gap-4 lg:grid-cols-2">
                        <div data-hd-sessions>
                            @foreach($payload['hd_sessions'] as $session)
                                <div class="mb-2 rounded-[var(--nc-radius-sm)] border border-slate-200 bg-white p-3 text-sm">
                                    <strong>{{ $session['patient'] }}</strong>
                                    <span class="text-slate-500"> · {{ $session['status'] }} · {{ $session['station'] ?? 'sem posição' }}</span>
                                </div>
                            @endforeach
                        </div>
                        <div data-appointments>
                            @foreach($payload['appointments'] as $appointment)
                                <div class="mb-2 rounded-[var(--nc-radius-sm)] border border-slate-200 bg-white p-3 text-sm">
                                    <strong>{{ $appointment['scheduled_at'] }}</strong>
                                    <span class="text-slate-700">{{ $appointment['patient'] }}</span>
                                    <span class="text-slate-500"> · {{ $appointment['status'] }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </x-operations.operation-section-card>
            </div>

            <div class="space-y-5">
                <x-operations.unit-snapshot-card :snapshot="$payload['unit_snapshot']" />
                <x-operations.operation-section-card title="Alertas ativos" icon="bell">
                    <x-operations.operational-alert-list :alerts="$payload['alerts']" />
                </x-operations.operation-section-card>
                <x-operations.operation-section-card title="Equipe de plantão" icon="users-round">
                    <div class="space-y-2" data-professionals>
                        @forelse($payload['professionals_on_duty'] as $professional)
                            <div class="rounded-[var(--nc-radius-sm)] border border-slate-200 bg-white p-3 text-sm">
                                <strong>{{ $professional['name'] }}</strong>
                                <span class="text-slate-500"> · {{ $professional['role'] }} · {{ $professional['starts_at'] }}-{{ $professional['ends_at'] }}</span>
                            </div>
                        @empty
                            <p class="text-sm text-slate-500">Sem plantões vigentes.</p>
                        @endforelse
                    </div>
                </x-operations.operation-section-card>
            </div>
        </div>
    </div>
</x-layouts.app>
