<x-layouts.app title="Editar guia" active="insurance-billing">
    <x-ui.card title="Dados da guia" subtitle="Revise os dados principais antes de salvar.">
        <form method="post" action="{{ route('insurance-billing.guides.update', $guide) }}" class="space-y-5">
            @csrf
            @method('put')

            <div class="grid gap-4 lg:grid-cols-3">
                <x-ui.select name="patient_id" label="Paciente">
                    @foreach($patients as $patient)
                        <option value="{{ $patient->id }}" @selected($guide->patient_id === $patient->id)>
                            {{ $patient->display_name }}
                        </option>
                    @endforeach
                </x-ui.select>

                <x-ui.select name="insurance_provider_id" label="Convênio">
                    @foreach($providers as $provider)
                        <option value="{{ $provider->id }}" @selected($guide->insurance_provider_id === $provider->id)>
                            {{ $provider->legal_name }}
                        </option>
                    @endforeach
                </x-ui.select>

                <x-ui.select name="guide_type" label="Tipo de guia">
                    @foreach(\App\Modules\InsuranceBilling\Enums\TissGuideType::cases() as $type)
                        <option value="{{ $type->value }}" @selected($guide->guide_type->value === $type->value)>
                            {{ $type->label() }}
                        </option>
                    @endforeach
                </x-ui.select>
            </div>

            <div class="flex justify-end">
                <x-ui.button type="submit">Salvar guia</x-ui.button>
            </div>
        </form>
    </x-ui.card>
</x-layouts.app>
