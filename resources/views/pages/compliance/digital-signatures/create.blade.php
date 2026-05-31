<x-layouts.app title="Preparar Assinatura" active="compliance" :breadcrumbs="[['label'=>'Compliance','href'=>route('compliance.index')],['label'=>'Assinaturas','href'=>route('compliance.digital-signatures.index')],['label'=>'Preparar']]">
    <form method="POST" action="{{ route('compliance.digital-signatures.store') }}" class="space-y-6">
        @csrf
        <div><h1 class="text-xl font-semibold text-slate-950">Preparar assinatura digital</h1><p class="mt-1 text-sm text-slate-500">Informe o tipo técnico do registro e o identificador interno.</p></div>
        <x-ui.card>
            <div class="grid gap-4 md:grid-cols-2">
                <x-ui.select name="signable_type" label="Registro clínico">
                    <option value="medical_record_entry">Entrada de prontuário</option><option value="soap_note">Evolução SOAP</option><option value="multidisciplinary_note">Evolução multidisciplinar</option><option value="medical_prescription">Prescrição médica</option><option value="patient_document">Documento do paciente</option><option value="exam_request">Solicitação de exame</option>
                </x-ui.select>
                <x-ui.input name="signable_id" label="ID do registro" required />
                <x-ui.select name="signature_type" label="Tipo de assinatura">
                    @foreach($types as $type)<option value="{{ $type->value }}">{{ $type->label() }}</option>@endforeach
                </x-ui.select>
                <x-ui.input type="datetime-local" name="expires_at" label="Expira em" />
                <x-ui.input name="title" label="Título do manifesto" />
                <x-ui.input name="signer_id" label="ID do assinante" />
            </div>
            <div class="mt-4"><x-ui.textarea name="description" label="Descrição"></x-ui.textarea></div>
            <div class="mt-4 flex justify-end"><x-ui.button icon="shield-check">Preparar</x-ui.button></div>
        </x-ui.card>
    </form>
</x-layouts.app>
