<x-layouts.app title="Financeiro" active="financial">
    <div class="space-y-5">
        <span class="sr-only">Financeiro enterprise</span>

        <x-ui.page-intro eyebrow="Receita e caixa" title="Painel financeiro" description="Acompanhe saldo, vencidos, receitas, despesas, DRE e fluxo de caixa operacional." icon="wallet">
            <x-ui.button :href="route('financial.transactions.create')" icon="plus">Nova transação</x-ui.button>
            <x-ui.button :href="route('financial.cash-flow.index')" variant="secondary" icon="activity">Fluxo de caixa</x-ui.button>
            <x-ui.button :href="route('financial.dre.index')" variant="secondary" icon="bar-chart-3">DRE</x-ui.button>
            <x-ui.button :href="route('financial.strategic-dashboard')" variant="secondary" icon="bar-chart-3">Estratégico</x-ui.button>
        </x-ui.page-intro>

        <div class="grid gap-3 md:grid-cols-2 lg:grid-cols-4"><x-financial.financial-alert-card title="Saldo operacional" value="R$ {{ number_format($metrics['operational_balance'],2,',','.') }}" /><x-financial.financial-alert-card title="Contas vencidas" :value="$metrics['overdue_payables']" /><x-financial.financial-alert-card title="Receitas do mês" value="R$ {{ number_format($metrics['monthly_revenue'],2,',','.') }}" /><x-financial.financial-alert-card title="Despesas do mês" value="R$ {{ number_format($metrics['monthly_expenses'],2,',','.') }}" /></div>
        <div class="grid gap-3 lg:grid-cols-3">@foreach($metrics['accounts'] as $account)<x-financial.account-balance-card :account="$account" />@endforeach</div>
        <x-ui.card title="Movimentações recentes" padding="p-4"><div class="space-y-2">@foreach($metrics['recent_flows'] as $flow)<x-financial.cash-flow-card :flow="$flow" />@endforeach</div></x-ui.card>
    </div>
</x-layouts.app>
