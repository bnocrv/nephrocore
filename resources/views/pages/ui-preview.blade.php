<x-layouts.app title="UI Preview" active="dashboard" :breadcrumbs="[['label' => 'Design System'], ['label' => 'UI Preview']]">
    <div class="space-y-6">
        <x-ui.alert type="info" title="Design system ativo">Esta página valida os componentes visuais reutilizáveis do NephroCore.</x-ui.alert>

        <x-ui.card title="Botões e Badges" subtitle="Estados principais para ações, feedback e status.">
            <div class="flex flex-wrap gap-3">
                <x-ui.button icon="check-circle">Primário</x-ui.button>
                <x-ui.button variant="secondary" icon="layers">Secundário</x-ui.button>
                <x-ui.button variant="dark" icon="sparkles">Executivo</x-ui.button>
                <x-ui.button variant="danger" icon="alert-triangle">Crítico</x-ui.button>
                <x-ui.button variant="ghost" icon="activity">Fantasma</x-ui.button>
            </div>
            <div class="mt-5 flex flex-wrap gap-2">
                <x-ui.badge variant="success" dot>Online</x-ui.badge>
                <x-ui.badge variant="primary">Clínico</x-ui.badge>
                <x-ui.badge variant="warning">Atenção</x-ui.badge>
                <x-ui.badge variant="danger">Crítico</x-ui.badge>
                <x-ui.badge variant="neutral">Planejado</x-ui.badge>
            </div>
        </x-ui.card>

        <section class="grid gap-4 lg:grid-cols-3">
            <x-ui.stat-card label="Pacientes Ativos" value="1.284" hint="Indicador executivo" icon="users" trend="+8,2%" />
            <x-ui.stat-card label="Sessões Hoje" value="96" hint="Turnos operacionais planejados" icon="heart-pulse" tone="blue" />
            <x-ui.stat-card label="Alertas" value="14" hint="Prioridade assistencial" icon="alert-triangle" tone="amber" />
        </section>

        <x-ui.card title="Formulários" subtitle="Campos reutilizáveis para telas operacionais.">
            <div class="grid gap-4 md:grid-cols-2">
                <x-ui.input name="patient" label="Paciente" placeholder="Buscar por nome ou código" hint="Use busca por nome, matrícula ou código." />
                <x-ui.select name="module" label="Módulo">
                    <option>Clínico</option>
                    <option>Hemodiálise</option>
                    <option>Faturamento</option>
                </x-ui.select>
                <div class="md:col-span-2">
                    <x-ui.textarea name="notes" label="Observação operacional" placeholder="Registre uma nota interna do fluxo." />
                </div>
            </div>
        </x-ui.card>

        <x-ui.card title="Tabela" subtitle="Estrutura visual para dados escaneáveis.">
            <x-ui.table :columns="['Módulo', 'Responsabilidade', 'Status']">
                <tr>
                    <td class="px-5 py-4 font-semibold text-slate-950">Clínico</td>
                    <td class="px-5 py-4 text-slate-600">Prontuário, exames e evoluções</td>
                    <td class="px-5 py-4"><x-ui.badge variant="primary">Fundação</x-ui.badge></td>
                </tr>
                <tr>
                    <td class="px-5 py-4 font-semibold text-slate-950">Hemodiálise</td>
                    <td class="px-5 py-4 text-slate-600">Sessões, recursos e operação dialítica</td>
                    <td class="px-5 py-4"><x-ui.badge variant="neutral">Planejado</x-ui.badge></td>
                </tr>
                <tr>
                    <td class="px-5 py-4 font-semibold text-slate-950">Compliance</td>
                    <td class="px-5 py-4 text-slate-600">LGPD, auditoria e evidências</td>
                    <td class="px-5 py-4"><x-ui.badge variant="success">Preparado</x-ui.badge></td>
                </tr>
            </x-ui.table>
        </x-ui.card>

        <x-ui.empty-state title="Estado vazio premium" description="Componente para telas sem registros, sem parecer uma página quebrada." icon="layers">
            <x-ui.button variant="secondary" icon="sparkles">Ação secundária</x-ui.button>
        </x-ui.empty-state>
    </div>
</x-layouts.app>
