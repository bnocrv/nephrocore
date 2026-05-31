@php($value = fn ($field, $default = null) => old($field, $patient->{$field} ?? $default))

<div class="space-y-6">
    <x-ui.card title="Dados pessoais">
        <div class="grid gap-4 md:grid-cols-3">
            <x-ui.input name="full_name" label="Nome completo" :value="$value('full_name')" required />
            <x-ui.input name="social_name" label="Nome social" :value="$value('social_name')" />
            <x-ui.input name="birth_date" label="Nascimento" type="date" :value="$value('birth_date')?->format('Y-m-d') ?? $value('birth_date')" required />
            <x-ui.select name="gender" label="Sexo">
                @foreach ($genders as $gender)<option value="{{ $gender->value }}" @selected($value('gender') === $gender->value)>{{ $gender->label() }}</option>@endforeach
            </x-ui.select>
            <x-ui.select name="marital_status" label="Estado civil">
                <option value="">Não informado</option>
                @foreach ($maritalStatuses as $status)<option value="{{ $status->value }}" @selected($value('marital_status') === $status->value)>{{ $status->label() }}</option>@endforeach
            </x-ui.select>
            <x-ui.input name="cpf" label="CPF" :value="$value('cpf')" />
            <x-ui.input name="rg" label="RG" :value="$value('rg')" />
            <x-ui.input name="rg_issuer" label="Órgão emissor" :value="$value('rg_issuer')" />
            <x-ui.input name="nationality" label="Nacionalidade" :value="$value('nationality', 'BR')" />
            <x-ui.input name="birth_place" label="Naturalidade" :value="$value('birth_place')" />
            <x-ui.input name="mother_name" label="Nome da mãe" :value="$value('mother_name')" />
            <x-ui.input name="father_name" label="Nome do pai" :value="$value('father_name')" />
        </div>
    </x-ui.card>

    <x-ui.card title="Contato e endereço">
        <div class="grid gap-4 md:grid-cols-3">
            <x-ui.input name="email" label="Email" type="email" :value="$value('email')" />
            <x-ui.input name="phone" label="Telefone" :value="$value('phone')" />
            <x-ui.input name="mobile_phone" label="Celular" :value="$value('mobile_phone')" />
            <x-ui.input name="zipcode" label="CEP" :value="$value('zipcode')" />
            <x-ui.input name="street" label="Logradouro" :value="$value('street')" class="md:col-span-2" />
            <x-ui.input name="number" label="Número" :value="$value('number')" />
            <x-ui.input name="complement" label="Complemento" :value="$value('complement')" />
            <x-ui.input name="district" label="Bairro" :value="$value('district')" />
            <x-ui.input name="city" label="Cidade" :value="$value('city')" />
            <x-ui.input name="state" label="UF" :value="$value('state')" />
            <x-ui.input name="country" label="País" :value="$value('country', 'BR')" />
        </div>
    </x-ui.card>

    <x-ui.card title="Dados clínicos iniciais">
        <div class="grid gap-4 md:grid-cols-4">
            <x-ui.select name="blood_type" label="Tipo sanguíneo"><option value="">Não informado</option>@foreach ($bloodTypes as $type)<option value="{{ $type->value }}" @selected($value('blood_type') === $type->value)>{{ $type->label() }}</option>@endforeach</x-ui.select>
            <x-ui.select name="rh_factor" label="Fator RH"><option value="">Não informado</option>@foreach ($rhFactors as $factor)<option value="{{ $factor->value }}" @selected($value('rh_factor') === $factor->value)>{{ $factor->label() }}</option>@endforeach</x-ui.select>
            <x-ui.input name="weight" label="Peso (kg)" type="number" step="0.01" :value="$value('weight')" />
            <x-ui.input name="height" label="Altura (m)" type="number" step="0.01" :value="$value('height')" />
        </div>
        <div class="mt-4 grid gap-4 md:grid-cols-3">
            @foreach (['allergies' => 'Alergias', 'comorbidities' => 'Comorbidades', 'observations' => 'Observações'] as $field => $label)
                <div><label class="text-sm font-semibold text-slate-700" for="{{ $field }}">{{ $label }}</label><textarea id="{{ $field }}" name="{{ $field }}" rows="4" class="nc-focus-ring mt-1.5 w-full rounded-[var(--nc-radius-sm)] border border-[var(--nc-border)] bg-white px-3 py-2 text-sm">{{ $value($field) }}</textarea></div>
            @endforeach
        </div>
    </x-ui.card>

    <x-ui.card title="Emergência e administrativo">
        <div class="grid gap-4 md:grid-cols-3">
            <x-ui.input name="emergency_contact_name" label="Contato de emergência" :value="$value('emergency_contact_name')" />
            <x-ui.input name="emergency_contact_phone" label="Telefone de emergência" :value="$value('emergency_contact_phone')" />
            <x-ui.select name="status" label="Status">@foreach ($statuses as $status)<option value="{{ $status->value }}" @selected($value('status', 'active') === $status->value)>{{ $status->label() }}</option>@endforeach</x-ui.select>
            <x-ui.select name="unit_id" label="Unidade"><option value="">Contexto atual</option>@foreach ($units as $unit)<option value="{{ $unit->id }}" @selected((int) $value('unit_id') === $unit->id)>{{ $unit->name }}</option>@endforeach</x-ui.select>
            <label class="flex items-center gap-3 rounded-[var(--nc-radius-sm)] border border-slate-200 px-3 py-2.5 text-sm font-semibold text-slate-700"><input type="hidden" name="lgpd_consent" value="0"><input type="checkbox" name="lgpd_consent" value="1" @checked($value('lgpd_consent')) class="rounded border-slate-300 text-teal-600"> Consentimento LGPD registrado</label>
            <label class="flex items-center gap-3 rounded-[var(--nc-radius-sm)] border border-slate-200 px-3 py-2.5 text-sm font-semibold text-slate-700"><input type="hidden" name="active" value="0"><input type="checkbox" name="active" value="1" @checked($value('active', true)) class="rounded border-slate-300 text-teal-600"> Cadastro ativo</label>
        </div>
    </x-ui.card>
</div>
