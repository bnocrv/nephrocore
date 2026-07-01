<x-layouts.app title="APACs SUS" active="sus">
    <div class="space-y-5">
        <x-ui.page-intro eyebrow="Faturamento SUS" title="APACs SUS" description="Controle autorizações, procedimentos, sessões realizadas e status de faturamento." icon="file-text">
            <x-ui.button :href="route('sus.apacs.create')" icon="plus">Nova APAC</x-ui.button>
        </x-ui.page-intro>

        <x-ui.card padding="p-0">
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead>
                        <tr>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-slate-500">Paciente</th>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-slate-500">Procedimento</th>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-slate-500">Sessões</th>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-slate-500">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($apacs as $a)
                            <tr class="hover:bg-blue-50/40">
                                <td class="px-5 py-4">
                                    <a class="font-semibold text-[var(--nc-primary)] hover:text-[var(--nc-primary-strong)]" href="{{ route('sus.apacs.show', $a) }}">
                                        {{ $a->patient->display_name }}
                                    </a>
                                </td>
                                <td class="px-5 py-4 text-slate-600">{{ $a->procedure_code }} / {{ $a->procedure_name }}</td>
                                <td class="px-5 py-4 text-slate-600">{{ $a->performed_sessions }}/{{ $a->approved_sessions ?? 'livre' }}</td>
                                <td class="px-5 py-4"><x-sus.apac-status-badge :status="$a->status" /></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-5 py-10">
                                    <x-ui.empty-state icon="file-text" title="Nenhuma APAC cadastrada" description="As autorizações SUS aparecerão aqui após o cadastro." />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-ui.card>

        {{ $apacs->links() }}
    </div>
</x-layouts.app>
