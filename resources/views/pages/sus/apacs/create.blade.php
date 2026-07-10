<x-layouts.app title="Nova APAC SUS" active="sus">
    <div class="nc-page-stack">
        <x-ui.page-intro
            icon="file-text"
            title="Nova APAC"
            description="Registre a autorização SUS com competência, procedimento e volume de sessões autorizado."
        />

        <x-ui.card title="Dados da autorização" subtitle="Preencha as informações mínimas para vincular a APAC à produção.">
            <form method="post" action="{{ route('sus.apacs.store') }}" class="grid gap-4 md:grid-cols-2">
                @csrf

                <x-ui.select label="Paciente" name="patient_id">
                    @foreach ($patients as $patient)
                        <option value="{{ $patient->id }}">{{ $patient->display_name }}</option>
                    @endforeach
                </x-ui.select>

                <x-ui.select label="Competência" name="competency_id">
                    @foreach ($competencies as $competency)
                        <option value="{{ $competency->id }}">{{ $competency->reference }}</option>
                    @endforeach
                </x-ui.select>

                <x-ui.input label="Procedimento" name="procedure_code" />
                <x-ui.input label="Nome do procedimento" name="procedure_name" />
                <x-ui.input label="Início" name="start_date" type="date" />
                <x-ui.input label="Fim" name="end_date" type="date" />
                <x-ui.input label="Sessões autorizadas" name="approved_sessions" type="number" />

                <div class="flex items-end md:col-span-2">
                    <x-ui.button type="submit" icon="save">Criar APAC</x-ui.button>
                </div>
            </form>
        </x-ui.card>
    </div>
</x-layouts.app>
