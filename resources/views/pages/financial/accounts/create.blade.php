<x-layouts.app title="Nova conta financeira" active="financial">
    <x-ui.card title="Dados da conta" subtitle="Cadastre a conta usada para caixa, recebimentos, pagamentos ou carteira digital.">
        <form method="POST" action="{{ route('financial.accounts.store') }}" class="space-y-5">
            @csrf

            <div class="grid gap-4 lg:grid-cols-3">
                <x-ui.input name="account_name" label="Nome da conta" :value="old('account_name')" required />

                <x-ui.select name="account_type" label="Tipo" required>
                    <option value="checking" @selected(old('account_type') === 'checking')>Conta corrente</option>
                    <option value="cash" @selected(old('account_type') === 'cash')>Caixa</option>
                    <option value="digital_wallet" @selected(old('account_type') === 'digital_wallet')>Carteira digital</option>
                    <option value="investment" @selected(old('account_type') === 'investment')>Investimento</option>
                </x-ui.select>

                <x-ui.input name="balance" type="number" step="0.01" label="Saldo inicial" :value="old('balance', '0')" required />
            </div>

            <x-ui.input name="bank_name" label="Banco" :value="old('bank_name')" />

            <div class="flex justify-end">
                <x-ui.button icon="plus">Criar conta</x-ui.button>
            </div>
        </form>
    </x-ui.card>
</x-layouts.app>
