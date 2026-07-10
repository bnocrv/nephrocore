<x-layouts.app title="Nova guia" active="insurance-billing">
    <x-ui.card title="Dados da guia" subtitle="Informe paciente, convênio e tipo de guia para iniciar o faturamento.">
        <form method="post" action="{{ route('insurance-billing.guides.store') }}" class="space-y-5">
            @csrf

            <div class="grid gap-4 lg:grid-cols-3">
                <x-ui.select name="patient_id" label="Paciente">
                    @foreach($patients as $patient)
                        <option value="{{ $patient->id }}">{{ $patient->display_name }}</option>
                    @endforeach
                </x-ui.select>

                <x-ui.select name="insurance_provider_id" label="Convênio">
                    @foreach($providers as $provider)
                        <option value="{{ $provider->id }}">{{ $provider->legal_name }}</option>
                    @endforeach
                </x-ui.select>

                <x-ui.select name="guide_type" label="Tipo de guia">
                    @foreach(\App\Modules\InsuranceBilling\Enums\TissGuideType::cases() as $type)
                        <option value="{{ $type->value }}">{{ $type->label() }}</option>
                    @endforeach
                </x-ui.select>
            </div>

            <div class="flex justify-end">
                <x-ui.button type="submit">Criar guia</x-ui.button>
            </div>
        </form>
    </x-ui.card>
</x-layouts.app>
