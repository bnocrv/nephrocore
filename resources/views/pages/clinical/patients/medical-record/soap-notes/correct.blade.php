<x-layouts.app title="Corrigir Evolução SOAP" active="clinical" :breadcrumbs="[['label' => 'Pacientes', 'href' => route('clinical.patients.index')], ['label' => $patient->display_name, 'href' => route('clinical.patients.show', $patient)], ['label' => 'Evoluções SOAP', 'href' => route('clinical.patients.medical-record.soap-notes.index', $patient)], ['label' => 'Correção']]">
    <div class="space-y-6">
        <x-ui.alert type="warning" title="Correção formal">
            A evolução original finalizada será preservada. A correção cria uma nova evolução vinculada, com justificativa obrigatória e auditoria própria.
        </x-ui.alert>

        <x-ui.card title="Evolução original" subtitle="{{ $soapNote->note_number }} · {{ $soapNote->finalized_at?->format('d/m/Y H:i') }}">
            <div class="grid gap-4 lg:grid-cols-2">
                <x-clinical.soap-section-card title="Avaliação original" :content="$soapNote->assessment" />
                <x-clinical.soap-section-card title="Plano original" :content="$soapNote->plan" />
            </div>
        </x-ui.card>

        <form method="POST" action="{{ route('clinical.patients.medical-record.soap-notes.correct.store', [$patient, $soapNote]) }}">
            @csrf
            <x-ui.card title="Justificativa da correção">
                <x-ui.textarea name="correction_reason" label="Justificativa obrigatória" rows="4">{{ old('correction_reason') }}</x-ui.textarea>
            </x-ui.card>
            @include('pages.clinical.patients.medical-record.soap-notes._form')
        </form>
    </div>
</x-layouts.app>
