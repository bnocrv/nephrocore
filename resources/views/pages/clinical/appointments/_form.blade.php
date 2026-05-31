<x-ui.card>
    <div class="grid gap-4 md:grid-cols-2">
        <x-ui.select name="patient_id" label="Paciente">@foreach($patients as $patient)<option value="{{ $patient->id }}" @selected(old('patient_id', $appointment->patient_id) == $patient->id)>{{ $patient->display_name }}</option>@endforeach</x-ui.select>
        <x-ui.select name="professional_user_id" label="Profissional">@foreach($professionals as $professional)<option value="{{ $professional->id }}" @selected(old('professional_user_id', $appointment->professional_user_id) == $professional->id)>{{ $professional->full_name }}</option>@endforeach</x-ui.select>
        <x-ui.select name="appointment_type" label="Tipo">@foreach($types as $type)<option value="{{ $type->value }}" @selected(old('appointment_type', $appointment->appointment_type) === $type->value)>{{ $type->label() }}</option>@endforeach</x-ui.select>
        <x-ui.select name="priority" label="Prioridade">@foreach($priorities as $priority)<option value="{{ $priority->value }}" @selected(old('priority', $appointment->priority ?: 'routine') === $priority->value)>{{ $priority->label() }}</option>@endforeach</x-ui.select>
        <x-ui.input name="scheduled_at" type="datetime-local" label="Início" :value="old('scheduled_at', $appointment->scheduled_at?->format('Y-m-d\\TH:i'))"/>
        <x-ui.input name="scheduled_end_at" type="datetime-local" label="Fim" :value="old('scheduled_end_at', $appointment->scheduled_end_at?->format('Y-m-d\\TH:i'))"/>
        <x-ui.input name="reason" label="Motivo/justificativa" :value="old('reason', $appointment->reason)"/>
        <div class="md:col-span-2"><x-ui.textarea name="clinical_indication" label="Indicação clínica">{{ old('clinical_indication', $appointment->clinical_indication) }}</x-ui.textarea></div>
    </div>
</x-ui.card>
