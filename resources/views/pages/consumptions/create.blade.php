<x-layouts.app title="Novo consumo" active="consumptions">
    <div class="nc-page-stack">
        <x-ui.card title="Dados do consumo" subtitle="Registre o consumo clínico antes da confirmação e baixa de estoque.">
            <form method="POST" action="{{ route('consumptions.store') }}" class="space-y-5">
                @csrf

                <div class="grid gap-4 lg:grid-cols-3">
                    <x-ui.select name="patient_id" label="Paciente" required>
                        @foreach($patients as $patient)
                            <option value="{{ $patient->id }}">{{ $patient->display_name ?? $patient->full_name }}</option>
                        @endforeach
                    </x-ui.select>

                    <x-ui.select name="consumption_context" label="Contexto" required>
                        <option value="hemodialysis_session">Sessão HD</option>
                        <option value="medication_administration">Administração medicamentosa</option>
                        <option value="medical_procedure">Procedimento médico</option>
                        <option value="dressing">Curativo</option>
                        <option value="emergency">Emergência</option>
                        <option value="other">Outro</option>
                    </x-ui.select>

                    <x-ui.input name="procedure_type" label="Procedimento" placeholder="Procedimento ou atendimento" />
                </div>

                <x-ui.card title="Item inicial" padding="p-4">
                    <div class="grid gap-4 lg:grid-cols-4">
                        <x-ui.select name="items[0][inventory_item_id]" label="Item" required>
                            @foreach($items as $item)
                                <option value="{{ $item->id }}">{{ $item->name }}</option>
                            @endforeach
                        </x-ui.select>

                        <x-ui.input name="items[0][quantity]" type="number" step="0.001" value="1" label="Quantidade" required />
                        <x-ui.input name="items[0][unit_of_measure]" value="un" label="Unidade" required />

                        <x-ui.select name="items[0][consumption_type]" label="Tipo" required>
                            <option value="manual">Manual</option>
                            <option value="protocol">Protocolo</option>
                            <option value="prescription">Prescrição</option>
                            <option value="emergency">Emergência</option>
                        </x-ui.select>
                    </div>
                </x-ui.card>

                <x-ui.textarea name="notes" label="Observações">{{ old('notes') }}</x-ui.textarea>

                <div class="flex justify-end">
                    <x-ui.button icon="package-check">Preparar consumo</x-ui.button>
                </div>
            </form>
        </x-ui.card>

        <x-consumptions.stock-balance-panel :items="$items->take(8)" />
    </div>
</x-layouts.app>
