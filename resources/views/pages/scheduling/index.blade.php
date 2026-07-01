<x-layouts.app title="Agenda inteligente" active="scheduling" :breadcrumbs="[['label' => 'Agenda inteligente']]">
    <x-slot:actions>
        @if (auth()->user()?->hasPermission('scheduling_engine.evaluate'))
            <x-ui.button :href="route('scheduling.evaluate.form')" icon="sparkles">Avaliar agenda</x-ui.button>
        @endif
    </x-slot:actions>

    <div class="space-y-6">
        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-ui.stat-card label="Conflitos abertos" :value="$summary['open_conflicts']" icon="calendar-x" tone="amber" />
            <x-ui.stat-card label="Conflitos críticos" :value="$summary['critical_conflicts']" icon="shield-alert" tone="red" />
            <x-ui.stat-card label="Sugestões pendentes" :value="$summary['pending_suggestions']" icon="sparkles" tone="blue" />
            <x-ui.stat-card label="Overrides recentes" :value="$summary['recent_overrides']" icon="history" tone="slate" />
        </section>

        <x-ui.card title="Agenda HD dos próximos 7 dias" subtitle="Visão semanal rápida por paciente, turno e cadeira.">
            <div class="grid gap-3 md:grid-cols-7">
                @foreach ($weekDays as $day)
                    <div class="min-h-40 rounded-[var(--nc-radius-sm)] border border-slate-200 bg-slate-50/70 p-3">
                        <p class="text-xs font-bold uppercase text-cyan-800">{{ $day['date']->translatedFormat('D') }}</p>
                        <p class="mt-1 text-sm font-semibold text-slate-950">{{ $day['date']->format('d/m') }}</p>
                        <div class="mt-3 space-y-2">
                            @forelse ($day['occurrences'] as $occurrence)
                                <div class="rounded-md border border-slate-200 bg-white px-2 py-2 text-xs">
                                    <p class="truncate font-semibold text-slate-800">{{ $occurrence->patient?->display_name ?? 'Paciente' }}</p>
                                    <p class="mt-1 text-slate-500">{{ $occurrence->shift?->name ?? 'Turno' }} · {{ $occurrence->station?->code ?? 'A definir' }}</p>
                                </div>
                            @empty
                                <p class="text-xs leading-5 text-slate-400">Sem sessões previstas.</p>
                            @endforelse
                        </div>
                    </div>
                @endforeach
            </div>
        </x-ui.card>

        <section class="grid gap-6 xl:grid-cols-3">
            <x-ui.card title="Motor de regras" subtitle="Regras determinísticas ativas na unidade.">
                <div class="space-y-3">
                    @forelse ($rules as $rule)
                        <a href="{{ route('scheduling.rules.show', $rule) }}" class="block rounded-[var(--nc-radius-sm)] border border-slate-200 p-3 hover:border-cyan-300">
                            <p class="text-sm font-semibold text-slate-950">{{ $rule->name }}</p>
                            <p class="mt-1 text-xs text-slate-500">{{ $rule->severity->label() }} · {{ $rule->context_type->label() }}</p>
                        </a>
                    @empty
                        <x-ui.empty-state icon="calendar-check" title="Sem regras ativas" description="Cadastre regras para avaliar conflitos automaticamente." />
                    @endforelse
                </div>
                <x-ui.button class="mt-4" :href="route('scheduling.rules.index')" variant="secondary">Ver regras</x-ui.button>
            </x-ui.card>

            <x-ui.card title="Conflitos prioritários" subtitle="Pendências que precisam de avaliação operacional.">
                <div class="space-y-3">
                    @forelse ($conflicts as $conflict)
                        <a href="{{ route('scheduling.conflicts.show', $conflict) }}" class="block rounded-[var(--nc-radius-sm)] border border-slate-200 p-3 hover:border-cyan-300">
                            <p class="text-sm font-semibold text-slate-950">{{ $conflict->title }}</p>
                            <p class="mt-1 text-xs text-slate-500">{{ $conflict->patient?->display_name ?? 'Sem paciente vinculado' }} · {{ $conflict->severity->label() }}</p>
                        </a>
                    @empty
                        <x-ui.empty-state icon="check-circle" title="Sem conflitos abertos" description="A operação não possui conflitos pendentes nesta unidade." />
                    @endforelse
                </div>
                <x-ui.button class="mt-4" :href="route('scheduling.conflicts.index')" variant="secondary">Ver conflitos</x-ui.button>
            </x-ui.card>

            <x-ui.card title="Sugestões inteligentes" subtitle="Alternativas geradas pelo motor de agenda.">
                <div class="space-y-3">
                    @forelse ($suggestions as $suggestion)
                        <div class="rounded-[var(--nc-radius-sm)] border border-slate-200 p-3">
                            <p class="text-sm font-semibold text-slate-950">{{ $suggestion->patient?->display_name ?? 'Sugestão operacional' }}</p>
                            <p class="mt-1 text-xs text-slate-500">Score {{ $suggestion->score }} · {{ $suggestion->reason }}</p>
                        </div>
                    @empty
                        <x-ui.empty-state icon="sparkles" title="Sem sugestões pendentes" description="Novas alternativas aparecerão quando o motor detectar oportunidades." />
                    @endforelse
                </div>
                <x-ui.button class="mt-4" :href="route('scheduling.suggestions.index')" variant="secondary">Ver sugestões</x-ui.button>
            </x-ui.card>
        </section>
    </div>
</x-layouts.app>
