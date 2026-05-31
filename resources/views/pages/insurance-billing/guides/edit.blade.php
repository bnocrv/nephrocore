<x-layouts.app title="Editar guia" active="insurance-billing">
    <form method="post" action="{{ route('insurance-billing.guides.update', $guide) }}" class="space-y-3 rounded border bg-white p-5">
        @csrf
        @method('put')
        <select name="patient_id" class="w-full rounded border">
            @foreach($patients as $patient)
                <option value="{{ $patient->id }}" @selected($guide->patient_id === $patient->id)>{{ $patient->display_name }}</option>
            @endforeach
        </select>
        <select name="insurance_provider_id" class="w-full rounded border">
            @foreach($providers as $provider)
                <option value="{{ $provider->id }}" @selected($guide->insurance_provider_id === $provider->id)>{{ $provider->legal_name }}</option>
            @endforeach
        </select>
        <select name="guide_type" class="w-full rounded border">
            @foreach(\App\Modules\InsuranceBilling\Enums\TissGuideType::cases() as $type)
                <option value="{{ $type->value }}" @selected($guide->guide_type->value === $type->value)>{{ $type->label() }}</option>
            @endforeach
        </select>
        <button class="rounded bg-slate-950 px-4 py-2 text-white">Salvar</button>
    </form>
</x-layouts.app>
