<x-layouts.admin title="Pacientes">
    <x-slot:actions>
        @can('create', App\Models\Base\Patient::class)
            <x-ui.button :href="route('admin.base.patients.create')">Novo paciente</x-ui.button>
        @endcan
    </x-slot:actions>

    <x-ui.card class="mb-5">
        <form method="GET" class="grid gap-3 lg:grid-cols-[1fr_220px_180px_auto]">
            <x-ui.input name="search" label="Busca rapida" :value="$search" placeholder="Nome, CPF ou prontuario" />
            <x-ui.select name="treatment_phase" label="Fase">
                <option value="">Todas</option>
                @foreach ($phaseOptions as $value => $label)
                    <option value="{{ $value }}" @selected($treatmentPhase === $value)>{{ $label }}</option>
                @endforeach
            </x-ui.select>
            <x-ui.select name="status" label="Status">
                <option value="">Todos</option>
                <option value="active" @selected($status === 'active')>Ativo</option>
                <option value="inactive" @selected($status === 'inactive')>Inativo</option>
                <option value="discharged" @selected($status === 'discharged')>Alta</option>
                <option value="deceased" @selected($status === 'deceased')>Obito</option>
            </x-ui.select>
            <div class="flex items-end">
                <x-ui.button class="w-full">Filtrar</x-ui.button>
            </div>
        </form>
    </x-ui.card>

    <x-ui.table :columns="['Paciente', 'Prontuário', 'Fase', 'Convênio', 'Contato', 'Status', 'Ações']">
        @forelse ($patients as $patient)
            <tr class="hover:bg-slate-50">
                <td class="px-4 py-3">
                    <p class="font-semibold text-slate-950">{{ $patient->display_name }}</p>
                    <p class="text-xs text-slate-500">{{ $patient->cpf ?: 'CPF nao informado' }}</p>
                </td>
                <td class="px-4 py-3 font-mono text-xs text-slate-700">{{ $patient->medical_record_number }}</td>
                <td class="px-4 py-3">
                    <x-ui.badge-status :status="$patient->treatment_phase?->badgeTone() ?? 'neutral'">
                        {{ $patient->treatment_phase?->label() ?? '-' }}
                    </x-ui.badge-status>
                </td>
                <td class="px-4 py-3 text-slate-600">{{ $patient->healthInsurance?->name ?? '-' }}</td>
                <td class="px-4 py-3 text-slate-600">{{ $patient->phone ?: '-' }}</td>
                <td class="px-4 py-3">
                    <x-ui.badge-status :status="$patient->status === 'active' ? 'active' : 'neutral'">{{ ucfirst($patient->status) }}</x-ui.badge-status>
                </td>
                <td class="px-4 py-3">
                    <div class="flex justify-end gap-2">
                        <x-ui.button variant="secondary" :href="route('admin.base.patients.show', $patient)" class="px-3 py-1.5">Abrir</x-ui.button>
                        @can('update', $patient)
                            <x-ui.button variant="secondary" :href="route('admin.base.patients.edit', $patient)" class="px-3 py-1.5">Editar</x-ui.button>
                        @endcan
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="7" class="px-4 py-10 text-center text-slate-500">Nenhum paciente encontrado.</td>
            </tr>
        @endforelse
    </x-ui.table>

    <div class="mt-4">{{ $patients->links() }}</div>
</x-layouts.admin>
