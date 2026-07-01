<x-layouts.app title="Pacientes" active="clinical" :breadcrumbs="[['label' => 'Clínico'], ['label' => 'Pacientes']]">
    <div class="space-y-6">
        <x-ui.page-intro
            eyebrow="Atendimento"
            title="Fila de pacientes"
            description="Busca, cadastro e acompanhamento assistencial com acesso rápido ao prontuário, contato e cobertura."
            icon="users"
        >
            @can('create', \App\Modules\Clinical\Models\Patient::class)
                <x-ui.button :href="route('clinical.patients.create')" icon="user-plus">Novo paciente</x-ui.button>
            @endcan
        </x-ui.page-intro>

        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
            <x-clinical.patient-metric-card label="Ativos" :value="$metrics['active']" icon="users" />
            <x-clinical.patient-metric-card label="Inativos" :value="$metrics['inactive']" icon="minus" />
            <x-clinical.patient-metric-card label="Transferidos" :value="$metrics['transferred']" icon="building-2" />
            <x-clinical.patient-metric-card label="Óbitos" :value="$metrics['deceased']" icon="alert-triangle" />
            <x-clinical.patient-metric-card label="Novos 30 dias" :value="$metrics['new']" icon="sparkles" />
        </section>

        <x-ui.filter-bar>
            <x-ui.input name="search" label="Busca" :value="$filters['search'] ?? ''" placeholder="Nome, CPF, matrícula..." class="md:col-span-4" />
            <x-ui.select name="status" label="Status" class="md:col-span-2"><option value="">Todos</option>@foreach ($statuses as $status)<option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>{{ $status->label() }}</option>@endforeach</x-ui.select>
            <x-ui.select name="gender" label="Sexo" class="md:col-span-2"><option value="">Todos</option>@foreach ($genders as $gender)<option value="{{ $gender->value }}" @selected(($filters['gender'] ?? '') === $gender->value)>{{ $gender->label() }}</option>@endforeach</x-ui.select>
            <x-ui.select name="age_range" label="Faixa etária" class="md:col-span-2"><option value="">Todas</option><option value="0-17" @selected(($filters['age_range'] ?? '') === '0-17')>0-17</option><option value="18-59" @selected(($filters['age_range'] ?? '') === '18-59')>18-59</option><option value="60-200" @selected(($filters['age_range'] ?? '') === '60-200')>60+</option></x-ui.select>
            <div class="flex items-end gap-2 md:col-span-2">
                <x-ui.button type="submit" icon="search">Filtrar</x-ui.button>
                <x-ui.button :href="route('clinical.patients.index')" variant="ghost">Limpar</x-ui.button>
            </div>
        </x-ui.filter-bar>

        <x-ui.table :columns="['Paciente', 'Matrícula', 'Status', 'Idade', 'Unidade', 'Telefone', 'Ações']">
            @forelse ($patients as $patient)
                <tr class="hover:bg-slate-50/80">
                    <td>
                        <p class="font-bold text-slate-950">{{ $patient->display_name }}</p>
                        <p class="text-xs text-slate-500">{{ $patient->formatted_cpf ?: 'CPF não informado' }}</p>
                    </td>
                    <td class="font-semibold text-slate-700">{{ $patient->registration_number }}</td>
                    <td><x-clinical.patient-status-badge :status="$patient->status" /></td>
                    <td class="text-slate-600">{{ $patient->age ?? '-' }}</td>
                    <td class="text-slate-600">{{ $patient->unit?->name ?? '-' }}</td>
                    <td class="text-slate-600">{{ $patient->formatted_phone ?? '-' }}</td>
                    <td>
                        <div class="flex gap-2">
                            <x-ui.button :href="route('clinical.patients.show', $patient)" variant="secondary" size="sm">Abrir</x-ui.button>
                            @can('update', $patient)
                                <x-ui.button :href="route('clinical.patients.edit', $patient)" variant="ghost" size="sm" icon="pencil"></x-ui.button>
                            @endcan
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="px-5 py-10"><x-ui.empty-state icon="users" title="Nenhum paciente encontrado" description="Cadastre o primeiro paciente ou ajuste os filtros." /></td></tr>
            @endforelse
        </x-ui.table>

        {{ $patients->links() }}
    </div>
</x-layouts.app>
