<x-layouts.app title="Dados laboratoriais HD" active="dialysis">
    <div class="space-y-6">
        <header><p class="text-xs font-semibold uppercase text-slate-500">{{ $session->session_number }}</p><h1 class="text-2xl font-semibold text-slate-950">Dados laboratoriais da sessão</h1><p class="text-sm text-slate-500">{{ $session->patient?->display_name }}</p></header>
        <div class="grid gap-4 lg:grid-cols-[1fr_360px]">
            <x-ui.card>
                <form method="POST" action="{{ route('dialysis.sessions.lab-data.store', $session) }}" class="grid gap-4 md:grid-cols-2">
                    @csrf
                    @foreach(['pre_bun_mg_dl'=>'BUN pré-diálise (mg/dL)','post_bun_mg_dl'=>'BUN pós-diálise (mg/dL)','pre_creatinine_mg_dl'=>'Creatinina pré (mg/dL)','post_creatinine_mg_dl'=>'Creatinina pós (mg/dL)','pre_weight_kg'=>'Peso pré-diálise (kg)','post_weight_kg'=>'Peso pós-diálise (kg)','dry_weight_kg'=>'Peso seco (kg)'] as $name => $label)
                        <x-ui.input :label="$label" :name="$name" type="number" step="0.01" :value="old($name, $session->indicator?->{$name})"/>
                    @endforeach
                    <div class="md:col-span-2"><x-ui.textarea label="Obs laboratório" name="calculation_notes">{{ old('calculation_notes', $session->indicator?->calculation_notes) }}</x-ui.textarea></div>
                    <div class="md:col-span-2 flex justify-end"><x-ui.button icon="save">Salvar e recalcular</x-ui.button></div>
                </form>
            </x-ui.card>
            <x-ui.card title="Indicadores atuais">
                <div class="space-y-4">
                    <x-dialysis.ktv-gauge :value="$session->indicator?->ktv_daugirdas" :target="$session->indicator?->ktv_target ?? 1.2"/>
                    <x-dialysis.lab-data-status :indicator="$session->indicator"/>
                    <p class="text-sm text-slate-600">BUN pré/pós habilitam Kt/V Daugirdas II e URR. Pesos ajudam UF total e UF rate.</p>
                </div>
            </x-ui.card>
        </div>
    </div>
</x-layouts.app>
