<x-layouts.admin :title="$patient->display_name">
    <x-slot:actions>
        <x-ui.button variant="secondary" :href="route('admin.base.patients.index')">Voltar</x-ui.button>
        @can('update', $patient)
            <x-ui.button :href="route('admin.base.patients.edit', $patient)">Editar paciente</x-ui.button>
        @endcan
    </x-slot:actions>

    <section class="mb-5 grid gap-4 lg:grid-cols-[320px_1fr]">
        <x-ui.card>
            <div class="flex items-center gap-4">
                <div class="grid h-20 w-20 place-items-center rounded-lg bg-blue-50 text-xl font-bold text-blue-700">
                    {{ strtoupper(substr($patient->display_name, 0, 2)) }}
                </div>
                <div>
                    <h2 class="text-lg font-bold text-slate-950">{{ $patient->display_name }}</h2>
                    <p class="text-sm text-slate-500">{{ $patient->medical_record_number }}</p>
                    <div class="mt-2 flex flex-wrap gap-2">
                        <x-ui.badge-status :status="$patient->status === 'active' ? 'active' : 'neutral'">{{ ucfirst($patient->status) }}</x-ui.badge-status>
                        <x-ui.badge-status :status="$patient->treatment_phase?->badgeTone() ?? 'neutral'">{{ $patient->treatment_phase?->label() }}</x-ui.badge-status>
                    </div>
                </div>
            </div>
            <dl class="mt-5 space-y-3 text-sm">
                <div class="flex justify-between gap-4"><dt class="text-slate-500">Idade</dt><dd class="font-medium">{{ $patient->age ?? '-' }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-slate-500">CPF</dt><dd class="font-medium">{{ $patient->cpf ?: '-' }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-slate-500">Convenio</dt><dd class="font-medium">{{ $patient->healthInsurance?->name ?? '-' }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-slate-500">Telefone</dt><dd class="font-medium">{{ $patient->phone ?: '-' }}</dd></div>
            </dl>
        </x-ui.card>

        <div class="grid gap-4 md:grid-cols-3">
            <x-ui.stat-card label="Alertas ativos" :value="$patient->activeClinicalAlerts()->count()" hint="Riscos clinicos em acompanhamento." tone="red" />
            <x-ui.stat-card label="Evolucoes" :value="$patient->clinicalEvolutions()->count()" hint="Registros multidisciplinares." tone="blue" />
            <x-ui.stat-card label="Exames" :value="$patient->exams()->count()" hint="Solicitacoes e resultados." tone="amber" />
        </div>
    </section>

    @php
        $tabs = [
            'summary' => 'Resumo',
            'record' => 'Prontuário',
            'evolutions' => 'Evolucoes',
            'alerts' => 'Alertas',
            'timeline' => 'Timeline',
        ];
    @endphp

    <div class="mb-5 flex flex-wrap gap-2">
        @foreach ($tabs as $key => $label)
            <a href="{{ route('admin.base.patients.show', [$patient, 'tab' => $key]) }}"
               class="rounded-md px-3 py-2 text-sm font-semibold {{ $tab === $key ? 'bg-cyan-700 text-white' : 'border border-slate-300 bg-white text-slate-700 hover:bg-slate-50' }}">
                {{ $label }}
            </a>
        @endforeach
    </div>

    @if ($tab === 'record')
        <x-ui.card title="Prontuário eletrônico" subtitle="Registro longitudinal do paciente.">
            <form method="POST" action="{{ route('admin.base.patients.medical-record.update', $patient) }}" class="space-y-4">
                @csrf
                @method('PUT')
                @foreach ([
                    'chief_complaint' => 'Queixa principal',
                    'clinical_history' => 'Historico clinico',
                    'family_history' => 'Historico familiar',
                    'allergies' => 'Alergias',
                    'chronic_diseases' => 'Doencas cronicas',
                    'current_medications' => 'Medicacoes em uso',
                    'observations' => 'Observacoes',
                ] as $field => $label)
                    <div>
                        <label class="text-sm font-medium text-slate-700" for="{{ $field }}">{{ $label }}</label>
                        <textarea id="{{ $field }}" name="{{ $field }}" rows="3" class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-cyan-700 focus:ring-2 focus:ring-blue-100">{{ old($field, $patient->medicalRecord?->{$field}) }}</textarea>
                    </div>
                @endforeach
                <div class="flex justify-end"><x-ui.button>Salvar prontuario</x-ui.button></div>
            </form>
        </x-ui.card>
    @elseif ($tab === 'evolutions')
        <div class="grid gap-5 xl:grid-cols-[420px_1fr]">
            <x-ui.card title="Nova evolucao">
                <form method="POST" action="{{ route('admin.base.patients.evolutions.store', $patient) }}" class="space-y-4">
                    @csrf
                    <x-ui.select name="evolution_type" label="Tipo">
                        @foreach ($evolutionTypes as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </x-ui.select>
                    <x-ui.select name="visibility" label="Visibilidade">
                        <option value="team">Equipe</option>
                        <option value="restricted">Restrita</option>
                    </x-ui.select>
                    <div>
                        <label class="text-sm font-medium text-slate-700" for="content">Conteudo</label>
                        <textarea id="content" name="content" rows="6" class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-cyan-700 focus:ring-2 focus:ring-blue-100"></textarea>
                    </div>
                    <x-ui.button>Registrar evolucao</x-ui.button>
                </form>
            </x-ui.card>
            <x-ui.card title="Histórico de evoluções">
                <div class="space-y-3">
                    @forelse ($patient->clinicalEvolutions as $evolution)
                        <article class="rounded-md border border-slate-200 p-4">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <p class="font-semibold">{{ $evolution->evolution_type?->label() }}</p>
                                <p class="text-xs text-slate-500">{{ $evolution->created_at?->format('d/m/Y H:i') }}</p>
                            </div>
                            <p class="mt-2 text-sm leading-6 text-slate-600">{{ $evolution->content }}</p>
                        </article>
                    @empty
                        <p class="text-sm text-slate-500">Nenhuma evolucao registrada.</p>
                    @endforelse
                </div>
            </x-ui.card>
        </div>
    @elseif ($tab === 'alerts')
        <div class="grid gap-5 xl:grid-cols-[420px_1fr]">
            <x-ui.card title="Novo alerta">
                <form method="POST" action="{{ route('admin.base.patients.alerts.store', $patient) }}" class="space-y-4">
                    @csrf
                    <x-ui.select name="type" label="Tipo">
                        @foreach ($alertTypes as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </x-ui.select>
                    <x-ui.select name="severity" label="Severidade">
                        <option value="low">Baixa</option>
                        <option value="medium">Media</option>
                        <option value="high">Alta</option>
                        <option value="critical">Critica</option>
                    </x-ui.select>
                    <div>
                        <label class="text-sm font-medium text-slate-700" for="message">Mensagem</label>
                        <textarea id="message" name="message" rows="5" class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-cyan-700 focus:ring-2 focus:ring-blue-100"></textarea>
                    </div>
                    <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                        <input type="checkbox" name="is_active" value="1" checked class="rounded border-slate-300 text-cyan-700">
                        Alerta ativo
                    </label>
                    <x-ui.button>Registrar alerta</x-ui.button>
                </form>
            </x-ui.card>
            <x-ui.card title="Alertas clinicos">
                <div class="space-y-3">
                    @forelse ($patient->clinicalAlerts as $alert)
                        <article class="rounded-md border border-slate-200 p-4">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <p class="font-semibold">{{ $alert->type?->label() }}</p>
                                <x-ui.badge-status :status="$alert->is_active ? 'warning' : 'neutral'">{{ $alert->severity }}</x-ui.badge-status>
                            </div>
                            <p class="mt-2 text-sm leading-6 text-slate-600">{{ $alert->message }}</p>
                        </article>
                    @empty
                        <p class="text-sm text-slate-500">Nenhum alerta registrado.</p>
                    @endforelse
                </div>
            </x-ui.card>
        </div>
    @elseif ($tab === 'timeline')
        <x-ui.card title="Timeline clinica" subtitle="Eventos unificados do paciente.">
            <div class="space-y-4">
                @forelse ($timeline as $event)
                    <article class="border-l-2 border-cyan-600 pl-4">
                        <p class="text-xs font-semibold uppercase text-blue-700">{{ $event['type'] }} - {{ $event['date']?->format('d/m/Y H:i') }}</p>
                        <h3 class="mt-1 font-semibold text-slate-950">{{ $event['title'] }}</h3>
                        <p class="mt-1 text-sm text-slate-600">{{ $event['description'] }}</p>
                    </article>
                @empty
                    <p class="text-sm text-slate-500">Nenhum evento clinico encontrado.</p>
                @endforelse
            </div>
        </x-ui.card>
    @else
        <x-ui.card title="Resumo clinico">
            <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                @foreach ([
                    'Nome completo' => $patient->full_name,
                    'Nome social' => $patient->social_name,
                    'Nascimento' => $patient->birth_date?->format('d/m/Y'),
                    'Genero' => $patient->gender,
                    'Tipo sanguineo' => $patient->blood_type,
                    'Contato emergencia' => $patient->emergency_contact,
                    'Endereco' => trim(($patient->address ?? '').' '.($patient->number ?? '')),
                    'Cidade/UF' => trim(($patient->city ?? '').'/'.($patient->state ?? ''), '/'),
                    'Observacoes' => $patient->observations,
                ] as $label => $value)
                    <div class="rounded-md border border-slate-200 bg-slate-50 p-4">
                        <p class="text-xs font-semibold uppercase text-slate-500">{{ $label }}</p>
                        <p class="mt-1 text-sm font-medium text-slate-950">{{ filled($value) ? $value : '-' }}</p>
                    </div>
                @endforeach
            </div>
        </x-ui.card>
    @endif
</x-layouts.admin>
