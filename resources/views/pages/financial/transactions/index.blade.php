<x-layouts.app title="Transações financeiras" active="financial">
    <x-slot:actions>
        <x-ui.button :href="route('financial.transactions.create')" icon="plus">Nova transação</x-ui.button>
    </x-slot:actions>

    <div class="space-y-2">
        @foreach ($transactions as $transaction)
            <a href="{{ route('financial.transactions.show', $transaction) }}" class="block rounded-[var(--nc-radius-md)] border border-slate-200 bg-white p-4">
                <div class="flex justify-between gap-3">
                    <div>
                        <strong>{{ $transaction->description ?: $transaction->document_number }}</strong>
                        <div class="text-sm text-slate-600">
                            {{ $transaction->transaction_type?->label() }} · venc. {{ $transaction->due_date?->format('d/m/Y') }} · {{ $transaction->account?->account_name }}
                        </div>
                    </div>

                    <div class="text-right">
                        <x-financial.transaction-status-badge :status="$transaction->status" />
                        <div class="mt-2 font-semibold">
                            R$ {{ number_format((float) $transaction->net_amount, 2, ',', '.') }}
                        </div>
                    </div>
                </div>
            </a>
        @endforeach
    </div>

    {{ $transactions->links() }}
</x-layouts.app>
