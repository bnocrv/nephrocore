<x-layouts.admin title="Detalhe da sessao">
    <x-slot:actions>
        <x-ui.button variant="secondary" :href="route('admin.dialysis.sessions.index')">Voltar</x-ui.button>
    </x-slot:actions>

    <section class="grid gap-5 xl:grid-cols-4">
        <x-ui.stat-card label="Paciente" :value="$session->patient?->display_name ?? '-'" hint="Paciente em atendimento." tone="primary" />
        <x-ui.stat-card label="Status" :value="str($session->status)->replace('_', ' ')->title()" hint="Estado assistencial da sessao." tone="blue" />
        <x-ui.stat-card label="Peso pre/pos" :value="($session->pre_weight ?? '-').' / '.($session->post_weight ?? '-')" hint="Controle de ultrafiltracao." tone="amber" />
        <x-ui.stat-card label="Intercorrencias" :value="$session->incidents->count()" hint="Eventos registrados." tone="red" />
    </section>

    <div class="mt-6 grid gap-5 xl:grid-cols-2">
        <x-ui.card title="Dados assistenciais">
            <dl class="grid gap-3 text-sm md:grid-cols-2">
                @foreach ([
                    'Unidade' => $session->unit?->name,
                    'Sala' => $session->room?->name,
                    'Maquina' => $session->equipment?->name,
                    'Profissional' => $session->responsibleProfessional?->name,
                    'PA pre' => $session->pre_blood_pressure,
                    'PA pos' => $session->post_blood_pressure,
                ] as $label => $value)
                    <div class="rounded-md bg-slate-50 p-3"><dt class="text-slate-500">{{ $label }}</dt><dd class="font-semibold">{{ $value ?: '-' }}</dd></div>
                @endforeach
            </dl>
        </x-ui.card>

        <x-ui.card title="Intercorrencias">
            <div class="space-y-3">
                @forelse ($session->incidents as $incident)
                    <article class="rounded-md border border-red-100 bg-red-50 p-4">
                        <p class="font-semibold text-red-950">{{ $incident->severity }}</p>
                        <p class="mt-1 text-sm text-red-800">{{ $incident->description }}</p>
                        <p class="mt-2 text-xs text-red-700">{{ $incident->action_taken }}</p>
                    </article>
                @empty
                    <p class="text-sm text-slate-500">Sem intercorrências registradas.</p>
                @endforelse
            </div>
        </x-ui.card>
    </div>
</x-layouts.admin>
