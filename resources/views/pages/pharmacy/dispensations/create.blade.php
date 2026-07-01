<x-layouts.app title="Nova dispensação" active="pharmacy">
    <div class="space-y-5">
        <x-ui.page-intro eyebrow="Farmácia clínica" title="Nova dispensação" description="Registre a solicitação inicial com paciente, tipo e item principal." icon="pill" />

        <x-ui.card>
            <form method="POST" action="{{ route('pharmacy.dispensations.store') }}" class="space-y-5">
                @csrf

                <div class="grid gap-4 lg:grid-cols-2">
                    <label class="block">
                        <span class="text-sm font-semibold text-slate-700">Paciente</span>
                        <select name="patient_id" class="mt-1 w-full">
                            @foreach($patients as $p)
                                <option value="{{ $p->id }}">{{ $p->display_name }}</option>
                            @endforeach
                        </select>
                    </label>

                    <label class="block">
                        <span class="text-sm font-semibold text-slate-700">Tipo de dispensação</span>
                        <select name="dispensation_type" class="mt-1 w-full">
                            <option value="prescription">Prescrição</option>
                            <option value="hemodialysis_session">Sessão HD</option>
                            <option value="emergency">Emergência</option>
                        </select>
                    </label>
                </div>

                <div class="rounded-[var(--nc-radius-md)] border border-slate-200 bg-slate-50/60 p-4">
                    <h2 class="text-sm font-bold text-slate-950">Item inicial</h2>
                    <div class="mt-3 grid gap-3 lg:grid-cols-[minmax(0,1fr)_160px_160px]">
                        <label class="block">
                            <span class="text-xs font-semibold uppercase text-slate-500">Medicamento</span>
                            <select name="items[0][inventory_item_id]" class="mt-1 w-full">
                                @foreach($items as $item)
                                    <option value="{{ $item->id }}">{{ $item->name }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="block">
                            <span class="text-xs font-semibold uppercase text-slate-500">Quantidade</span>
                            <input name="items[0][quantity]" type="number" step="0.001" value="1" class="mt-1 w-full">
                        </label>
                        <label class="block">
                            <span class="text-xs font-semibold uppercase text-slate-500">Unidade</span>
                            <input name="items[0][unit_of_measure]" value="un" class="mt-1 w-full">
                        </label>
                    </div>
                </div>

                <div class="flex justify-end">
                    <x-ui.button icon="check">Criar dispensação</x-ui.button>
                </div>
            </form>
        </x-ui.card>
    </div>
</x-layouts.app>
