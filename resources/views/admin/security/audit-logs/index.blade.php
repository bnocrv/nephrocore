<x-layouts.admin title="Auditoria">
    <form method="GET" class="mb-5 flex max-w-md gap-2">
        <input name="action" value="{{ $action }}" placeholder="Filtrar por acao"
               class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-teal-600 focus:ring-2 focus:ring-teal-100">
        <button class="rounded-md bg-slate-900 px-4 py-2 text-sm font-semibold text-white">Filtrar</button>
    </form>

    <section class="overflow-hidden rounded-lg border border-slate-200 bg-white">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-500">
                <tr>
                    <th class="px-4 py-3">Data</th>
                    <th class="px-4 py-3">Acao</th>
                    <th class="px-4 py-3">Usuario</th>
                    <th class="px-4 py-3">Entidade</th>
                    <th class="px-4 py-3">IP</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($logs as $log)
                    <tr>
                        <td class="px-4 py-3 text-slate-600">{{ $log->created_at?->format('d/m/Y H:i:s') }}</td>
                        <td class="px-4 py-3 font-semibold text-slate-950">{{ $log->action }}</td>
                        <td class="px-4 py-3">{{ $log->user?->full_name ?? 'Sistema' }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ class_basename($log->entity_type) }} #{{ $log->entity_id }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $log->ip_address }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </section>

    <div class="mt-4">{{ $logs->links() }}</div>
</x-layouts.admin>
