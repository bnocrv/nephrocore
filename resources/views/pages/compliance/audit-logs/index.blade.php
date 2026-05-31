<x-layouts.app title="Audit Logs" active="compliance" :breadcrumbs="[['label' => 'Compliance', 'url' => route('compliance.index')], ['label' => 'Audit Logs']]">
    <x-slot:actions>
        <x-ui.button href="{{ route('compliance.audit-logs.export', request()->query()) }}" variant="secondary" icon="download">Exportar CSV</x-ui.button>
    </x-slot:actions>

    <div class="space-y-6">
        <x-ui.card padding="p-5">
            <form method="GET" action="{{ route('compliance.audit-logs.index') }}" class="grid gap-4 lg:grid-cols-4">
                <x-ui.input name="search" label="Busca" :value="$filters['search'] ?? ''" placeholder="Evento, descrição, URL ou usuário" />
                <x-ui.input name="module" label="Módulo" :value="$filters['module'] ?? ''" />
                <x-ui.input name="action" label="Ação" :value="$filters['action'] ?? ''" />
                <x-ui.input name="ip_address" label="IP" :value="$filters['ip_address'] ?? ''" />
                <x-ui.select name="severity" label="Severidade">
                    <option value="">Todas</option>
                    @foreach (['info','notice','warning','critical'] as $severity)
                        <option value="{{ $severity }}" @selected(($filters['severity'] ?? '') === $severity)>{{ str($severity)->headline() }}</option>
                    @endforeach
                </x-ui.select>
                <x-ui.select name="status" label="Status">
                    <option value="">Todos</option>
                    @foreach (['success','failed','blocked'] as $status)
                        <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ str($status)->headline() }}</option>
                    @endforeach
                </x-ui.select>
                <x-ui.input name="from" type="date" label="De" :value="$filters['from'] ?? ''" />
                <x-ui.input name="to" type="date" label="Até" :value="$filters['to'] ?? ''" />
                <div class="lg:col-span-4 flex justify-end">
                    <x-ui.button icon="search">Filtrar</x-ui.button>
                </div>
            </form>
        </x-ui.card>

        <x-ui.table :columns="['Evento', 'Usuário', 'Módulo', 'Severidade', 'Status', 'IP', 'Data']">
            @forelse ($logs as $log)
                <tr class="transition hover:bg-slate-50/80">
                    <td class="px-5 py-4">
                        <a href="{{ route('compliance.audit-logs.show', $log) }}" class="font-semibold text-slate-950 hover:text-teal-700">{{ $log->description }}</a>
                        <p class="mt-1 text-xs text-slate-500">{{ $log->event }}</p>
                    </td>
                    <td class="px-5 py-4 text-sm text-slate-600">{{ $log->user?->email ?? 'Sistema' }}</td>
                    <td class="px-5 py-4"><x-ui.badge variant="neutral">{{ $log->module }}</x-ui.badge></td>
                    <td class="px-5 py-4"><x-audit.severity-badge :severity="$log->severity" /></td>
                    <td class="px-5 py-4"><x-audit.status-badge :status="$log->status" /></td>
                    <td class="px-5 py-4 text-sm text-slate-600">{{ $log->ip_address ?: '-' }}</td>
                    <td class="px-5 py-4 text-sm text-slate-600">{{ $log->occurred_at?->format('d/m/Y H:i:s') }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="px-5 py-12"><x-ui.empty-state icon="shield-check" title="Nenhum log encontrado" description="Ajuste os filtros ou gere novos eventos no sistema." /></td></tr>
            @endforelse
        </x-ui.table>

        {{ $logs->links() }}
    </div>
</x-layouts.app>
