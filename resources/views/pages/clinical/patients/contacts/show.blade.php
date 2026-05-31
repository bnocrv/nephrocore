<x-layouts.app title="Contato do paciente" active="clinical" :breadcrumbs="[['label' => 'Pacientes', 'href' => route('clinical.patients.index')], ['label' => $patient->display_name, 'href' => route('clinical.patients.show', $patient)], ['label' => 'Contatos', 'href' => route('clinical.patients.contacts.index', $patient)], ['label' => $contact->display_name]]">
    <div class="grid gap-6 xl:grid-cols-[1fr_360px]">
        <div class="space-y-6">
            <x-ui.card>
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h1 class="text-xl font-semibold text-slate-950">{{ $contact->display_name }}</h1>
                        <p class="mt-1 text-sm text-slate-500">{{ $contact->full_name }} · {{ $contact->relationshipLabel() }}</p>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <x-clinical.contact-type-badge :type="$contact->contact_type" />
                        <x-clinical.contact-relationship-badge :relationship="$contact->relationship_type" />
                        @if(! $contact->active)<span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-500">Inativo</span>@endif
                    </div>
                </div>
            </x-ui.card>

            <div class="grid gap-6 lg:grid-cols-2">
                <x-clinical.patient-info-section title="Contato" :items="[
                    'Email' => $contact->email,
                    'Telefone' => $contact->phone,
                    'Celular' => $contact->mobile_phone,
                    'WhatsApp' => $contact->whatsapp_phone,
                    'Método preferencial' => $contact->preferredMethodLabel(),
                    'Melhor horário' => $contact->best_contact_time,
                ]" />
                <x-clinical.patient-info-section title="Endereço" :items="[
                    'Documento' => $contact->formatted_document,
                    'CEP' => $contact->zipcode,
                    'Endereço' => trim(($contact->street ?: '').' '.($contact->number ?: '')),
                    'Bairro' => $contact->district,
                    'Cidade/UF' => trim(($contact->city ?: '').'/'.($contact->state ?: ''), '/'),
                    'Contato permitido' => $contact->contact_allowed ? 'Sim' : 'Não',
                ]" />
            </div>

            <x-ui.card title="Responsabilidades">
                <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                    <x-clinical.contact-authorization-badge :allowed="$contact->is_primary" label="Principal" />
                    <x-clinical.contact-authorization-badge :allowed="$contact->is_emergency_contact" label="Emergência" />
                    <x-clinical.contact-authorization-badge :allowed="$contact->is_legal_responsible" label="Responsável legal" />
                    <x-clinical.contact-authorization-badge :allowed="$contact->is_financial_responsible" label="Responsável financeiro" />
                    <x-clinical.contact-authorization-badge :allowed="$contact->is_caregiver" label="Cuidador" />
                    <x-clinical.contact-authorization-badge :allowed="$contact->is_authorized_companion" label="Acompanhante" />
                </div>
            </x-ui.card>

            <x-ui.card title="Autorizações">
                <div class="grid gap-2 sm:grid-cols-2">
                    <x-clinical.contact-authorization-badge :allowed="$contact->can_receive_clinical_info" label="Recebe informação clínica" />
                    <x-clinical.contact-authorization-badge :allowed="$contact->can_receive_financial_info" label="Recebe informação financeira" />
                    <x-clinical.contact-authorization-badge :allowed="$contact->can_pickup_documents" label="Retira documentos" />
                    <x-clinical.contact-authorization-badge :allowed="$contact->can_authorize_procedures" label="Autoriza procedimentos" />
                </div>
            </x-ui.card>

            <x-ui.card title="Observações">
                <p class="whitespace-pre-line text-sm leading-7 text-slate-700">{{ $contact->notes ?: 'Sem observações operacionais.' }}</p>
                @can('viewSensitiveNotes', $contact)
                    @if($contact->sensitive_notes)
                        <div class="mt-4 rounded-[var(--nc-radius-sm)] border border-amber-200 bg-amber-50 p-4">
                            <p class="text-xs font-semibold uppercase text-amber-700">Notas sensíveis</p>
                            <p class="mt-2 whitespace-pre-line text-sm leading-7 text-amber-900">{{ $contact->sensitive_notes }}</p>
                        </div>
                    @endif
                @endcan
            </x-ui.card>
        </div>

        <aside class="space-y-6">
            <x-ui.card title="Ações">
                <div class="space-y-3">
                    @can('update', $contact)
                        <x-ui.button class="w-full" variant="secondary" :href="route('clinical.patients.contacts.edit', [$patient, $contact])" icon="pencil">Editar</x-ui.button>
                    @endcan
                    @can('setPrimary', $contact)
                        @unless($contact->is_primary)
                            <form method="POST" action="{{ route('clinical.patients.contacts.set-primary', [$patient, $contact]) }}">@csrf @method('PATCH')<x-ui.button class="w-full" variant="secondary" icon="star">Definir principal</x-ui.button></form>
                        @endunless
                    @endcan
                    @if($contact->active)
                        @can('deactivate', $contact)
                            <form method="POST" action="{{ route('clinical.patients.contacts.deactivate', [$patient, $contact]) }}">@csrf @method('PATCH')<x-ui.button class="w-full" variant="danger" icon="x">Desativar</x-ui.button></form>
                        @endcan
                    @else
                        @can('activate', $contact)
                            <form method="POST" action="{{ route('clinical.patients.contacts.activate', [$patient, $contact]) }}">@csrf @method('PATCH')<x-ui.button class="w-full" icon="check">Ativar</x-ui.button></form>
                        @endcan
                    @endif
                </div>
            </x-ui.card>

            <x-ui.card title="Rastreabilidade">
                <dl class="space-y-3 text-sm">
                    <div><dt class="text-slate-500">Criado por</dt><dd class="font-semibold text-slate-950">{{ $contact->createdBy?->full_name ?? 'Sistema' }}</dd></div>
                    <div><dt class="text-slate-500">Atualizado por</dt><dd class="font-semibold text-slate-950">{{ $contact->updatedBy?->full_name ?? 'Sistema' }}</dd></div>
                    <div><dt class="text-slate-500">Unidade</dt><dd class="font-semibold text-slate-950">{{ $contact->unit?->name ?? $patient->unit?->name }}</dd></div>
                </dl>
            </x-ui.card>
        </aside>
    </div>
</x-layouts.app>
