<x-layouts.app title="Corrigir Evolução Multidisciplinar" active="clinical" :breadcrumbs="[['label' => 'Pacientes', 'href' => route('clinical.patients.index')], ['label' => $patient->display_name, 'href' => route('clinical.patients.show', $patient)], ['label' => 'Evoluções Multidisciplinares', 'href' => route('clinical.patients.medical-record.multidisciplinary-notes.index', $patient)], ['label' => 'Correção']]">
    <div class="space-y-6">
        <x-ui.alert type="warning" title="Correção formal">A nota original finalizada será preservada. A correção cria uma nova nota vinculada, com justificativa obrigatória e auditoria própria.</x-ui.alert>
        <x-ui.card title="Nota original" subtitle="{{ $note->note_number }} · {{ $note->display_discipline }}">
            <div class="grid gap-4 lg:grid-cols-2">
                <x-clinical.soap-section-card title="Avaliação original" :content="$note->assessment" />
                <x-clinical.soap-section-card title="Plano original" :content="$note->plan" />
            </div>
        </x-ui.card>
        <form method="POST" action="{{ route('clinical.patients.medical-record.multidisciplinary-notes.correct.store', [$patient, $note]) }}">
            @csrf
            <x-ui.card title="Justificativa da correção"><x-ui.textarea name="correction_reason" label="Justificativa obrigatória" rows="4">{{ old('correction_reason') }}</x-ui.textarea></x-ui.card>
            @include('pages.clinical.patients.medical-record.multidisciplinary-notes._form')
        </form>
    </div>
</x-layouts.app>
