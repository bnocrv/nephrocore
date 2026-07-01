<x-layouts.admin title="Dashboard">
    <section class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
        @foreach ($summaryCards as $card)
            <x-ui.stat-card :label="$card['label']" :value="$card['value']" :hint="$card['hint']" :tone="$card['tone']" />
        @endforeach
    </section>

    <div class="mt-6 grid gap-5 xl:grid-cols-[1.4fr_1fr]">
        <x-ui.card title="Próximas sessões" subtitle="Agenda de diálise priorizada por horário.">
            <div class="space-y-3">
                @forelse ($upcomingSessions as $schedule)
                    <div class="flex items-center justify-between gap-4 rounded-md border border-slate-200 bg-slate-50 p-4">
                        <div>
                            <p class="font-semibold text-slate-950">{{ $schedule->patient?->display_name }}</p>
                            <p class="mt-1 text-sm text-slate-500">{{ $schedule->unit?->name }} - {{ $schedule->room?->name ?? 'Sala a definir' }}</p>
                        </div>
                        <div class="text-right">
                            <p class="text-sm font-semibold text-slate-950">{{ $schedule->scheduled_start_at?->format('d/m H:i') }}</p>
                            <x-ui.badge-status status="info">{{ $schedule->status }}</x-ui.badge-status>
                        </div>
                    </div>
                @empty
                    <div class="rounded-md border border-dashed border-slate-300 p-6 text-center text-sm text-slate-500">
                        Nenhuma sessao futura encontrada.
                    </div>
                @endforelse
            </div>
        </x-ui.card>

        <x-ui.card title="Alertas clinicos" subtitle="Riscos ativos que precisam de atencao.">
            <div class="space-y-3">
                @forelse ($clinicalAlerts as $alert)
                    <article class="rounded-md border border-red-100 bg-red-50 p-4">
                        <div class="flex items-center justify-between gap-3">
                            <p class="font-semibold text-red-950">{{ $alert->patient?->display_name }}</p>
                            <x-ui.badge-status status="warning">{{ $alert->severity }}</x-ui.badge-status>
                        </div>
                        <p class="mt-2 text-sm leading-5 text-red-800">{{ $alert->message }}</p>
                    </article>
                @empty
                    <div class="rounded-md border border-dashed border-slate-300 p-6 text-center text-sm text-slate-500">
                        Nenhum alerta ativo.
                    </div>
                @endforelse
            </div>
        </x-ui.card>
    </div>

    <div class="mt-6 grid gap-5 xl:grid-cols-3">
        <x-ui.card title="Resumo financeiro" subtitle="Indicadores de recebiveis.">
            <dl class="space-y-4 text-sm">
                <div class="flex justify-between gap-4"><dt class="text-slate-500">Em aberto</dt><dd class="font-bold">R$ {{ number_format((float) $financeSummary['open_receivables'], 2, ',', '.') }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-slate-500">Vencidos</dt><dd class="font-bold text-red-700">R$ {{ number_format((float) $financeSummary['overdue_receivables'], 2, ',', '.') }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-slate-500">Recebido no mes</dt><dd class="font-bold text-emerald-700">R$ {{ number_format((float) $financeSummary['received_month'], 2, ',', '.') }}</dd></div>
            </dl>
        </x-ui.card>

        <x-ui.card title="Estoque crítico" subtitle="Itens abaixo do mínimo operacional.">
            <div class="space-y-3">
                @forelse ($criticalProducts as $product)
                    <div class="flex items-center justify-between rounded-md bg-slate-50 p-3">
                        <div>
                            <p class="font-semibold">{{ $product->name }}</p>
                            <p class="text-xs text-slate-500">Minimo: {{ $product->minimum_stock }}</p>
                        </div>
                        <x-ui.badge-status status="warning">{{ $product->current_stock ?? 0 }}</x-ui.badge-status>
                    </div>
                @empty
                    <p class="text-sm text-slate-500">Sem itens críticos.</p>
                @endforelse
            </div>
        </x-ui.card>

        <x-ui.card title="Validade de lotes" subtitle="Materiais vencendo nos proximos 45 dias.">
            <div class="space-y-3">
                @forelse ($expiringBatches as $batch)
                    <div class="rounded-md bg-amber-50 p-3">
                        <p class="font-semibold text-amber-950">{{ $batch->product?->name }}</p>
                        <p class="text-xs text-amber-700">Lote {{ $batch->lot_number }} vence em {{ $batch->expires_at?->format('d/m/Y') }}</p>
                    </div>
                @empty
                    <p class="text-sm text-slate-500">Nenhum lote proximo do vencimento.</p>
                @endforelse
            </div>
        </x-ui.card>
    </div>

    <x-ui.card title="Indicadores operacionais" subtitle="Leitura rápida da operação clínica." class="mt-6">
        <div class="grid gap-3 md:grid-cols-4">
            @foreach (['Clínico' => 'Pacientes em acompanhamento', 'Diálise' => 'Agenda e sessões', 'Estoque' => 'Insumos e validade', 'Financeiro' => 'Recebíveis e glosas'] as $label => $description)
                <div class="rounded-md border border-slate-200 bg-slate-50 p-4">
                    <p class="font-semibold text-slate-950">{{ $label }}</p>
                    <p class="mt-1 text-sm text-slate-500">{{ $description }}</p>
                    <div class="mt-4 h-2 rounded-full bg-slate-200">
                        <div class="h-2 rounded-full bg-cyan-500" style="width: {{ ['Clínico' => 82, 'Diálise' => 68, 'Estoque' => 54, 'Financeiro' => 74][$label] }}%"></div>
                    </div>
                </div>
            @endforeach
        </div>
    </x-ui.card>
</x-layouts.admin>
