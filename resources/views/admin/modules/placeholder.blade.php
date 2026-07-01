@php
    $moduleCards = [
        ['Fila operacional', 'Itens pendentes para validacao e execucao.', '12'],
        ['Registros recentes', 'Ultimas movimentacoes do modulo.', '8'],
        ['Alertas', 'Pontos que exigem atencao da equipe.', '3'],
    ];

    $moduleActions = [
        'Revisar pendencias',
        'Abrir painel',
        'Exportar futuramente',
    ];
@endphp

<x-layouts.admin :title="$title">
    <section class="grid gap-5 xl:grid-cols-[1.2fr_0.8fr]">
        <x-ui.card>
            <div class="max-w-3xl">
                <p class="text-sm font-semibold uppercase tracking-wide text-cyan-800">Modulo operacional</p>
                <h2 class="mt-2 text-2xl font-bold text-slate-950">{{ $title }}</h2>
                <p class="mt-3 leading-7 text-slate-600">{{ $description }}</p>
                <div class="mt-5 rounded-md border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                    Modulo em desenvolvimento incremental. A rota esta funcional, o layout esta padronizado e esta area ja esta pronta para receber regras especificas sem quebrar a navegacao.
                </div>
            </div>
        </x-ui.card>

        <x-ui.card title="Acoes rapidas" subtitle="Atalhos previstos para a proxima camada funcional.">
            <div class="space-y-2">
                @foreach ($moduleActions as $action)
                    <button class="w-full rounded-md border border-slate-300 bg-white px-4 py-2 text-left text-sm font-semibold text-slate-700 hover:bg-slate-50">
                        {{ $action }}
                    </button>
                @endforeach
            </div>
        </x-ui.card>
    </section>

    <section class="mt-6 grid gap-4 md:grid-cols-3">
        @foreach ($moduleCards as [$label, $hint, $value])
            <x-ui.stat-card :label="$label" :hint="$hint" :value="$value" tone="slate" />
        @endforeach
    </section>

    <x-ui.card title="Estrutura visual pronta" subtitle="Exemplo de tabela operacional para evitar telas vazias ou quebradas." class="mt-6">
        <x-ui.table :columns="['Item', 'Status', 'Responsavel', 'Atualizacao']">
            @foreach ([
                ['Fluxo principal', 'Em desenho', 'Equipe NephroCore', now()->subHours(2)->format('d/m H:i')],
                ['Filtros e listagem', 'Planejado', 'Produto', now()->subDay()->format('d/m H:i')],
                ['Exportacao', 'Futuro', 'Backoffice', now()->subDays(2)->format('d/m H:i')],
            ] as [$item, $status, $owner, $date])
                <tr>
                    <td class="px-4 py-3 font-semibold text-slate-950">{{ $item }}</td>
                    <td class="px-4 py-3"><x-ui.badge-status status="info">{{ $status }}</x-ui.badge-status></td>
                    <td class="px-4 py-3 text-slate-600">{{ $owner }}</td>
                    <td class="px-4 py-3 text-slate-500">{{ $date }}</td>
                </tr>
            @endforeach
        </x-ui.table>
    </x-ui.card>
</x-layouts.admin>
