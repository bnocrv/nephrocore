<x-layouts.admin title="Sessões de Diálise">
    <x-ui.card class="mb-5">
        <form method="GET" class="grid gap-3 md:grid-cols-[180px_220px_auto]">
            <x-ui.input name="date" label="Data" type="date" :value="$date" />
            <x-ui.select name="status" label="Status">
                <option value="">Todos</option>
                @foreach ($statuses as $option)
                    <option value="{{ $option }}" @selected($status === $option)>{{ str($option)->replace('_', ' ')->title() }}</option>
                @endforeach
            </x-ui.select>
            <div class="flex items-end"><x-ui.button class="w-full">Filtrar</x-ui.button></div>
        </form>
    </x-ui.card>

    <x-ui.table :columns="['Paciente', 'Sala/Maquina', 'Profissional', 'Inicio/Fim', 'Peso', 'PA', 'Status', 'Acoes']">
        @forelse ($sessions as $session)
            <tr class="hover:bg-slate-50">
                <td class="px-4 py-3 font-semibold text-slate-950">{{ $session->patient?->display_name }}</td>
                <td class="px-4 py-3 text-slate-600">{{ $session->room?->name ?? '-' }}<br><span class="text-xs">{{ $session->equipment?->name ?? 'Maquina a definir' }}</span></td>
                <td class="px-4 py-3 text-slate-600">{{ $session->responsibleProfessional?->name ?? '-' }}</td>
                <td class="px-4 py-3 text-slate-600">{{ $session->started_at?->format('d/m H:i') ?? '-' }}<br>{{ $session->finished_at?->format('d/m H:i') ?? '-' }}</td>
                <td class="px-4 py-3 text-slate-600">{{ $session->pre_weight ?? '-' }} / {{ $session->post_weight ?? '-' }}</td>
                <td class="px-4 py-3 text-slate-600">{{ $session->pre_blood_pressure ?? '-' }} / {{ $session->post_blood_pressure ?? '-' }}</td>
                <td class="px-4 py-3"><x-ui.badge-status status="info">{{ str($session->status)->replace('_', ' ')->title() }}</x-ui.badge-status></td>
                <td class="px-4 py-3 text-right"><x-ui.button variant="secondary" :href="route('admin.dialysis.sessions.show', $session)" class="px-3 py-1.5">Detalhes</x-ui.button></td>
            </tr>
        @empty
            <tr><td colspan="8" class="px-4 py-10 text-center text-slate-500">Nenhuma sessao encontrada.</td></tr>
        @endforelse
    </x-ui.table>
    <div class="mt-4">{{ $sessions->links() }}</div>
</x-layouts.admin>
