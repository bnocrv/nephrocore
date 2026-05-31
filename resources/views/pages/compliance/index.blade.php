<x-layouts.app title="Compliance" active="compliance" :breadcrumbs="[['label' => 'Compliance']]">
    <x-slot:actions>
        <x-ui.button href="{{ route('compliance.audit-logs.index') }}" icon="shield-check">Audit logs</x-ui.button>
    </x-slot:actions>

    <div class="space-y-6">
        <div class="grid gap-4 md:grid-cols-4">
            <x-ui.stat-card label="Críticos 24h" :value="$criticalLast24h" icon="alert-triangle" tone="red" />
            <x-ui.stat-card label="Ações bloqueadas" :value="$blockedActions" icon="lock" tone="amber" />
            <x-ui.stat-card label="Alterações admin" :value="$adminChanges" icon="users" tone="blue" />
            <x-ui.stat-card label="Severidades" :value="$severitySummary->count()" icon="bar-chart-3" tone="emerald" />
        </div>

        <section class="grid gap-6 xl:grid-cols-[1fr_420px]">
            <x-ui.card title="Eventos Recentes" subtitle="Trilha real de responsabilidade e rastreabilidade LGPD.">
                <div class="space-y-3">
                    @forelse ($latestEvents as $log)
                        <x-audit.timeline-item :log="$log" />
                    @empty
                        <x-ui.empty-state icon="shield-check" title="Sem eventos" description="A auditoria começará a aparecer conforme o sistema for utilizado." />
                    @endforelse
                </div>
            </x-ui.card>

            <div class="space-y-6">
                <x-ui.card title="Logins recentes" subtitle="Autenticações registradas na auditoria.">
                    <div class="space-y-3">
                        @forelse ($recentLogins as $log)
                            <div class="rounded-[var(--nc-radius-sm)] bg-slate-50 p-3">
                                <p class="text-sm font-semibold text-slate-950">{{ $log->user?->email ?? 'Usuário não identificado' }}</p>
                                <p class="mt-1 text-xs text-slate-500">{{ $log->occurred_at?->format('d/m/Y H:i:s') }} · {{ $log->ip_address }}</p>
                            </div>
                        @empty
                            <p class="text-sm text-slate-500">Nenhum login registrado.</p>
                        @endforelse
                    </div>
                </x-ui.card>

                <x-ui.card title="IPs recentes" subtitle="Origem dos eventos registrados.">
                    <div class="space-y-2">
                        @foreach ($recentIps as $ip)
                            <div class="flex items-center justify-between rounded-md bg-slate-50 px-3 py-2 text-sm">
                                <span class="font-semibold text-slate-700">{{ $ip->ip_address }}</span>
                                <x-ui.badge variant="neutral">{{ $ip->total }}</x-ui.badge>
                            </div>
                        @endforeach
                    </div>
                </x-ui.card>
            </div>
        </section>
    </div>
</x-layouts.app>
