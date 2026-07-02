<x-layouts.app title="Nova conciliação" active="pharmacy">
    <form method="POST" action="{{ route('pharmacy.reconciliations.store') }}" class="nc-card space-y-3 rounded-[var(--nc-radius-md)] border border-[var(--nc-border)] bg-white p-4">
        @csrf

        <select name="patient_id" class="w-full">
            @foreach ($patients as $patient)
                <option value="{{ $patient->id }}">{{ $patient->display_name }}</option>
            @endforeach
        </select>

        <input type="hidden" name="source" value="patient_report">

        <textarea name="home_medications" class="w-full" placeholder="Medicamentos domiciliares"></textarea>
        <textarea name="current_medications" class="w-full" placeholder="Medicamentos atuais"></textarea>

        <x-ui.button icon="save">Salvar</x-ui.button>
    </form>
</x-layouts.app>
