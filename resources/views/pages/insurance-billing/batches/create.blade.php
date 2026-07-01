<x-layouts.app title="Novo lote TISS" active="insurance-billing">
    <form method="post" action="{{ route('insurance-billing.batches.store') }}" class="space-y-3 rounded-[var(--nc-radius-md)] border border-slate-200 bg-white p-5">
        @csrf
        <select name="insurance_provider_id" class="w-full rounded-[var(--nc-radius-sm)] border border-slate-300">
            @foreach ($providers as $provider)
                <option value="{{ $provider->id }}">{{ $provider->legal_name }}</option>
            @endforeach
        </select>
        <input name="competence_month" value="{{ now()->month }}" class="w-full rounded-[var(--nc-radius-sm)] border border-slate-300">
        <input name="competence_year" value="{{ now()->year }}" class="w-full rounded-[var(--nc-radius-sm)] border border-slate-300">
        <x-ui.button icon="plus">Criar lote</x-ui.button>
    </form>
</x-layouts.app>
