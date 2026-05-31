<x-layouts.app title="Contatos do paciente" active="clinical" :breadcrumbs="[['label' => 'Pacientes', 'href' => route('clinical.patients.index')], ['label' => $patient->display_name, 'href' => route('clinical.patients.show', $patient)], ['label' => 'Contatos']]">
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-semibold text-slate-950">Contatos e Responsáveis</h1>
                <p class="mt-1 text-sm text-slate-500">{{ $patient->display_name }} · {{ $patient->registration_number }}</p>
            </div>
            @can('create', [\App\Modules\Clinical\Models\PatientContact::class, $patient])
                <x-ui.button :href="route('clinical.patients.contacts.create', $patient)" icon="user-plus">Novo contato</x-ui.button>
            @endcan
        </div>

        <div class="grid gap-3 md:grid-cols-3 xl:grid-cols-6">
            <x-clinical.patient-metric-card label="Total" :value="$metrics['total']" icon="users" />
            <x-clinical.patient-metric-card label="Ativos" :value="$metrics['active']" icon="badge-check" />
            <x-clinical.patient-metric-card label="Emergência" :value="$metrics['emergency']" icon="phone-call" />
            <x-clinical.patient-metric-card label="Legal" :value="$metrics['legal']" icon="shield-check" />
            <x-clinical.patient-metric-card label="Financeiro" :value="$metrics['financial']" icon="receipt" />
            <x-clinical.patient-metric-card label="Cuidadores" :value="$metrics['caregivers']" icon="heart-handshake" />
        </div>

        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
            <x-clinical.contact-responsibility-card title="Principal" :contact="$patient->primaryContact()->first()" icon="star" />
            <x-clinical.contact-responsibility-card title="Emergência" :contact="$patient->emergencyContacts()->first()" icon="phone-call" />
            <x-clinical.contact-responsibility-card title="Responsável legal" :contact="$patient->legalResponsibles()->first()" icon="shield-check" />
            <x-clinical.contact-responsibility-card title="Responsável financeiro" :contact="$patient->financialResponsibles()->first()" icon="receipt" />
        </div>

        <x-ui.card>
            <form method="GET" class="grid gap-3 lg:grid-cols-[1fr_190px_190px_150px_190px_190px_auto]">
                <input name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Buscar nome, telefone, email ou documento" class="rounded-[var(--nc-radius-sm)] border border-[var(--nc-border)] px-3 py-2 text-sm">
                <select name="contact_type" class="rounded-[var(--nc-radius-sm)] border border-[var(--nc-border)] px-3 py-2 text-sm">
                    <option value="">Tipo</option>
                    @foreach($types as $type)<option value="{{ $type->value }}" @selected(($filters['contact_type'] ?? '') === $type->value)>{{ $type->label() }}</option>@endforeach
                </select>
                <select name="relationship_type" class="rounded-[var(--nc-radius-sm)] border border-[var(--nc-border)] px-3 py-2 text-sm">
                    <option value="">Parentesco</option>
                    @foreach($relationships as $relationship)<option value="{{ $relationship->value }}" @selected(($filters['relationship_type'] ?? '') === $relationship->value)>{{ $relationship->label() }}</option>@endforeach
                </select>
                <select name="status" class="rounded-[var(--nc-radius-sm)] border border-[var(--nc-border)] px-3 py-2 text-sm">
                    <option value="">Status</option>
                    <option value="active" @selected(($filters['status'] ?? '') === 'active')>Ativo</option>
                    <option value="inactive" @selected(($filters['status'] ?? '') === 'inactive')>Inativo</option>
                </select>
                <select name="responsibility" class="rounded-[var(--nc-radius-sm)] border border-[var(--nc-border)] px-3 py-2 text-sm">
                    <option value="">Responsabilidade</option>
                    @foreach(['is_primary' => 'Principal', 'is_emergency_contact' => 'Emergência', 'is_legal_responsible' => 'Legal', 'is_financial_responsible' => 'Financeiro', 'is_caregiver' => 'Cuidador', 'is_authorized_companion' => 'Acompanhante'] as $field => $label)
                        <option value="{{ $field }}" @selected(($filters['responsibility'] ?? '') === $field)>{{ $label }}</option>
                    @endforeach
                </select>
                <select name="authorization" class="rounded-[var(--nc-radius-sm)] border border-[var(--nc-border)] px-3 py-2 text-sm">
                    <option value="">Autorização</option>
                    @foreach(['can_receive_clinical_info' => 'Info clínica', 'can_receive_financial_info' => 'Info financeira', 'can_pickup_documents' => 'Retira documentos', 'can_authorize_procedures' => 'Autoriza procedimentos'] as $field => $label)
                        <option value="{{ $field }}" @selected(($filters['authorization'] ?? '') === $field)>{{ $label }}</option>
                    @endforeach
                </select>
                <x-ui.button icon="search">Filtrar</x-ui.button>
            </form>
        </x-ui.card>

        <x-ui.card padding="p-0">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-slate-500">Contato</th>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-slate-500">Vínculo</th>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-slate-500">Responsabilidades</th>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-slate-500">Autorizações</th>
                            <th class="px-5 py-3 text-right text-xs font-semibold uppercase text-slate-500">Ações</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @forelse($contacts as $contact)
                            <tr>
                                <td class="px-5 py-4">
                                    <p class="text-sm font-semibold text-slate-950">{{ $contact->display_name }}</p>
                                    <p class="mt-1 text-xs text-slate-500">{{ $contact->formatted_phone ?: 'Sem telefone' }} · {{ $contact->email ?: 'sem email' }}</p>
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex flex-wrap gap-2">
                                        <x-clinical.contact-type-badge :type="$contact->contact_type" />
                                        <x-clinical.contact-relationship-badge :relationship="$contact->relationship_type" />
                                    </div>
                                </td>
                                <td class="px-5 py-4 text-sm text-slate-600">{{ ucfirst($contact->responsibility_summary) }}</td>
                                <td class="px-5 py-4 text-sm text-slate-600">{{ ucfirst($contact->authorization_summary) }}</td>
                                <td class="px-5 py-4 text-right">
                                    <div class="inline-flex gap-2">
                                        <x-ui.button size="sm" variant="secondary" :href="route('clinical.patients.contacts.show', [$patient, $contact])">Abrir</x-ui.button>
                                        @can('update', $contact)
                                            <x-ui.button size="sm" variant="secondary" :href="route('clinical.patients.contacts.edit', [$patient, $contact])">Editar</x-ui.button>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-5 py-10"><x-ui.empty-state icon="users" title="Nenhum contato cadastrado" description="Cadastre contatos familiares, emergenciais, legais e financeiros para reduzir risco operacional." /></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="border-t border-slate-100 px-5 py-4">{{ $contacts->links() }}</div>
        </x-ui.card>
    </div>
</x-layouts.app>
