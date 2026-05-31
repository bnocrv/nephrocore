<div class="grid gap-6 xl:grid-cols-[1fr_360px]">
    <div class="space-y-6">
        <x-ui.card title="Identificação" subtitle="Vínculo familiar, legal ou operacional do paciente.">
            <div class="grid gap-4 md:grid-cols-2">
                <x-ui.input name="full_name" label="Nome completo" :value="old('full_name', $contact->full_name)" required />
                <x-ui.input name="preferred_name" label="Nome preferencial" :value="old('preferred_name', $contact->preferred_name)" />
                <x-ui.select name="relationship_type" label="Parentesco" required>
                    @foreach($relationships as $relationship)
                        <option value="{{ $relationship->value }}" @selected(old('relationship_type', $contact->relationship_type) === $relationship->value)>{{ $relationship->label() }}</option>
                    @endforeach
                </x-ui.select>
                <x-ui.select name="contact_type" label="Tipo de contato" required>
                    @foreach($types as $type)
                        <option value="{{ $type->value }}" @selected(old('contact_type', $contact->contact_type) === $type->value)>{{ $type->label() }}</option>
                    @endforeach
                </x-ui.select>
                <x-ui.input name="document" label="Documento" :value="old('document', $contact->document)" />
                <x-ui.input type="date" name="birth_date" label="Nascimento" :value="old('birth_date', $contact->birth_date?->format('Y-m-d'))" />
            </div>
        </x-ui.card>

        <x-ui.card title="Contato e endereço">
            <div class="grid gap-4 md:grid-cols-2">
                <x-ui.input type="email" name="email" label="Email" :value="old('email', $contact->email)" />
                <x-ui.input name="phone" label="Telefone" :value="old('phone', $contact->phone)" />
                <x-ui.input name="mobile_phone" label="Celular" :value="old('mobile_phone', $contact->mobile_phone)" />
                <x-ui.input name="whatsapp_phone" label="WhatsApp" :value="old('whatsapp_phone', $contact->whatsapp_phone)" />
                <x-ui.input name="zipcode" label="CEP" :value="old('zipcode', $contact->zipcode)" />
                <x-ui.input name="street" label="Logradouro" :value="old('street', $contact->street)" />
                <x-ui.input name="number" label="Número" :value="old('number', $contact->number)" />
                <x-ui.input name="complement" label="Complemento" :value="old('complement', $contact->complement)" />
                <x-ui.input name="district" label="Bairro" :value="old('district', $contact->district)" />
                <x-ui.input name="city" label="Cidade" :value="old('city', $contact->city)" />
                <x-ui.input name="state" label="UF" maxlength="2" :value="old('state', $contact->state)" />
                <x-ui.input name="country" label="País" :value="old('country', $contact->country ?: 'Brasil')" />
            </div>
        </x-ui.card>

        <x-ui.card title="Observações" subtitle="Notas sensíveis aparecem apenas para perfis autorizados e geram auditoria.">
            <div class="grid gap-4">
                <x-ui.textarea name="notes" label="Observações operacionais">{{ old('notes', $contact->notes) }}</x-ui.textarea>
                @can('viewSensitiveNotes', $contact)
                    <x-ui.textarea name="sensitive_notes" label="Observações sensíveis">{{ old('sensitive_notes', $contact->sensitive_notes) }}</x-ui.textarea>
                @endcan
            </div>
        </x-ui.card>
    </div>

    <aside class="space-y-6">
        <x-ui.card title="Responsabilidades">
            <div class="space-y-3 text-sm">
                @foreach(['is_primary' => 'Contato principal', 'is_emergency_contact' => 'Contato de emergência', 'is_legal_responsible' => 'Responsável legal', 'is_financial_responsible' => 'Responsável financeiro', 'is_caregiver' => 'Cuidador', 'is_authorized_companion' => 'Acompanhante autorizado'] as $field => $label)
                    <label class="flex items-center gap-3 rounded-[var(--nc-radius-sm)] border border-[var(--nc-border)] p-3">
                        <input type="checkbox" name="{{ $field }}" value="1" @checked(old($field, $contact->{$field})) class="rounded border-slate-300">
                        <span class="font-medium text-slate-700">{{ $label }}</span>
                    </label>
                @endforeach
            </div>
        </x-ui.card>

        <x-ui.card title="Autorizações LGPD">
            @can('manageAuthorizations', $contact)
                <div class="space-y-3 text-sm">
                    @foreach(['can_receive_clinical_info' => 'Receber informação clínica', 'can_receive_financial_info' => 'Receber informação financeira', 'can_pickup_documents' => 'Retirar documentos', 'can_authorize_procedures' => 'Autorizar procedimentos'] as $field => $label)
                        <label class="flex items-center gap-3 rounded-[var(--nc-radius-sm)] border border-[var(--nc-border)] p-3">
                            <input type="checkbox" name="{{ $field }}" value="1" @checked(old($field, $contact->{$field})) class="rounded border-slate-300">
                            <span class="font-medium text-slate-700">{{ $label }}</span>
                        </label>
                    @endforeach
                </div>
            @else
                <p class="text-sm leading-6 text-slate-500">Seu perfil não altera autorizações de compartilhamento.</p>
            @endcan
        </x-ui.card>

        <x-ui.card title="Preferências">
            <input type="hidden" name="contact_allowed" value="0">
            <label class="mb-4 flex items-center gap-3 rounded-[var(--nc-radius-sm)] border border-[var(--nc-border)] p-3 text-sm">
                <input type="checkbox" name="contact_allowed" value="1" @checked(old('contact_allowed', $contact->exists ? $contact->contact_allowed : true)) class="rounded border-slate-300">
                <span class="font-medium text-slate-700">Contato permitido</span>
            </label>
            <div class="space-y-4">
                <x-ui.select name="preferred_contact_method" label="Método preferencial">
                    <option value="">Sem preferência</option>
                    @foreach($methods as $method)
                        <option value="{{ $method->value }}" @selected(old('preferred_contact_method', $contact->preferred_contact_method) === $method->value)>{{ $method->label() }}</option>
                    @endforeach
                </x-ui.select>
                <x-ui.input name="best_contact_time" label="Melhor horário" :value="old('best_contact_time', $contact->best_contact_time)" />
            </div>
        </x-ui.card>
    </aside>
</div>
