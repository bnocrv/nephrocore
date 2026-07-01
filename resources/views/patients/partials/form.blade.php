@csrf
@if ($patient->exists)
    @method('PUT')
@endif

<div class="grid gap-4 lg:grid-cols-3">
    <x-ui.input name="medical_record_number" label="Numero do prontuario" :value="$patient->medical_record_number" required />
    <x-ui.input name="full_name" label="Nome completo" :value="$patient->full_name" required />
    <x-ui.input name="social_name" label="Nome social" :value="$patient->social_name" />
    <x-ui.input name="cpf" label="CPF" :value="$patient->cpf" />
    <x-ui.input name="sus_card" label="Cartao SUS" :value="$patient->sus_card" />
    <x-ui.input name="birth_date" label="Data de nascimento" type="date" :value="$patient->birth_date?->format('Y-m-d')" />
    <x-ui.input name="gender" label="Genero" :value="$patient->gender" />
    <x-ui.input name="marital_status" label="Estado civil" :value="$patient->marital_status" />
    <x-ui.input name="blood_type" label="Tipo sanguineo" :value="$patient->blood_type" />
    <x-ui.input name="phone" label="Telefone" :value="$patient->phone" />
    <x-ui.input name="secondary_phone" label="Telefone secundario" :value="$patient->secondary_phone" />
    <x-ui.input name="email" label="E-mail" type="email" :value="$patient->email" />
    <x-ui.input name="mother_name" label="Nome da mae" :value="$patient->mother_name" />
    <x-ui.input name="father_name" label="Nome do pai" :value="$patient->father_name" />
    <x-ui.input name="emergency_contact" label="Contato de emergencia" :value="$patient->emergency_contact" />
    <x-ui.input name="emergency_phone" label="Telefone de emergencia" :value="$patient->emergency_phone" />
    <x-ui.select name="health_insurance_id" label="Convenio">
        <option value="">Sem convenio</option>
        @foreach ($healthInsurances as $id => $name)
            <option value="{{ $id }}" @selected((string) old('health_insurance_id', $patient->health_insurance_id) === (string) $id)>{{ $name }}</option>
        @endforeach
    </x-ui.select>
    <x-ui.select name="status" label="Status">
        @foreach ($statuses as $value => $label)
            <option value="{{ $value }}" @selected(old('status', $patient->status ?: 'active') === $value)>{{ $label }}</option>
        @endforeach
    </x-ui.select>
    <x-ui.select name="treatment_phase" label="Fase do tratamento">
        @foreach ($phaseOptions as $value => $label)
            <option value="{{ $value }}" @selected(old('treatment_phase', $patient->treatment_phase?->value ?: 'conservative') === $value)>{{ $label }}</option>
        @endforeach
    </x-ui.select>
    <x-ui.input name="admission_date" label="Data de admissao" type="date" :value="$patient->admission_date?->format('Y-m-d')" />
    <x-ui.input name="discharge_date" label="Data de alta" type="date" :value="$patient->discharge_date?->format('Y-m-d')" />
    <x-ui.input name="death_date" label="Data de obito" type="date" :value="$patient->death_date?->format('Y-m-d')" />
    <x-ui.input name="zip_code" label="CEP" :value="$patient->zip_code" />
    <x-ui.input name="address" label="Endereco" :value="$patient->address" />
    <x-ui.input name="number" label="Numero" :value="$patient->number" />
    <x-ui.input name="district" label="Bairro" :value="$patient->district" />
    <x-ui.input name="city" label="Cidade" :value="$patient->city" />
    <x-ui.input name="state" label="UF" :value="$patient->state" />
    <x-ui.input name="complement" label="Complemento" :value="$patient->complement" />
    <x-ui.input name="photo" label="Foto" type="file" />
</div>

<div class="mt-4">
    <label for="observations" class="text-sm font-medium text-slate-700">Observacoes</label>
    <textarea id="observations" name="observations" rows="4" class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-cyan-700 focus:ring-2 focus:ring-cyan-100">{{ old('observations', $patient->observations) }}</textarea>
</div>

<div class="mt-6 flex justify-end gap-2">
    <x-ui.button variant="secondary" :href="route('admin.base.patients.index')">Cancelar</x-ui.button>
    <x-ui.button>Salvar paciente</x-ui.button>
</div>
