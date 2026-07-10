<x-layouts.app title="Nova transação financeira" active="financial">
    <form method="POST" action="{{ route('financial.transactions.store') }}" class="nc-card space-y-4 rounded-[var(--nc-radius-md)] border border-[var(--nc-border)] bg-white p-4">
        @csrf

        <div class="grid gap-3 lg:grid-cols-3">
            <select name="transaction_type">
                <option value="payable">Conta a pagar</option>
                <option value="receivable">Conta a receber</option>
                <option value="payroll">Folha</option>
                <option value="reimbursement">Reembolso</option>
                <option value="adjustment">Ajuste</option>
            </select>

            <select name="financial_account_id">
                @foreach ($accounts as $account)
                    <option value="{{ $account->id }}">{{ $account->account_name }}</option>
                @endforeach
            </select>

            <input name="amount" type="number" step="0.01" placeholder="Valor">
        </div>

        <div class="grid gap-3 lg:grid-cols-3">
            <select name="cost_center_id">
                @foreach ($costCenters as $center)
                    <option value="{{ $center->id }}">{{ $center->name }}</option>
                @endforeach
            </select>

            <select name="category_id">
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}">{{ $category->name }}</option>
                @endforeach
            </select>

            <input name="due_date" type="date">
        </div>

        <textarea name="description" class="w-full" placeholder="Descrição operacional"></textarea>
        <textarea name="notes" class="w-full" placeholder="Justificativa/observações"></textarea>

        <x-ui.button icon="check-circle">Preparar transação</x-ui.button>
    </form>
</x-layouts.app>
