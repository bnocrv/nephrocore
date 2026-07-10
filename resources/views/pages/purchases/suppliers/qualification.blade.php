<x-layouts.app title="Qualificação de fornecedor" active="inventory">
    <div class="nc-page-stack">
        <x-ui.page-intro
            icon="shield-check"
            title="Qualificação de fornecedor"
            description="Registre status, risco e validade da qualificação para apoiar compras seguras."
        />

        <div class="grid gap-5 lg:grid-cols-[minmax(0,1fr)_minmax(320px,0.65fr)]">
            <x-ui.card title="Histórico de qualificação">
                <div class="grid gap-3">
                    @forelse ($supplier->qualifications as $qualification)
                        <article class="rounded-[var(--nc-radius-md)] border border-slate-200 bg-slate-50 p-4 text-sm">
                            <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                                <div class="flex flex-wrap items-center gap-2">
                                    <x-purchases.supplier-qualification-badge :status="$qualification->status" />
                                    <strong class="text-slate-900">{{ $qualification->risk_level?->label() }}</strong>
                                </div>
                                <span class="text-xs font-semibold text-slate-500">
                                    Validade {{ $qualification->expires_at?->format('d/m/Y') ?? 'sem vencimento' }}
                                </span>
                            </div>
                            @if ($qualification->notes)
                                <p class="mt-3 leading-6 text-slate-600">{{ $qualification->notes }}</p>
                            @endif
                        </article>
                    @empty
                        <x-ui.empty-state title="Sem qualificação registrada" description="Registre a primeira avaliação para liberar uma trilha de compras mais segura." icon="shield-check" />
                    @endforelse
                </div>
            </x-ui.card>

            <x-ui.card title="Nova avaliação">
                <form method="POST" action="{{ route('purchases.suppliers.qualification.store', $supplier) }}" class="space-y-4">
                    @csrf

                    <x-ui.select label="Status" name="status">
                        @foreach ($statuses as $status)
                            <option value="{{ $status->value }}">{{ $status->label() }}</option>
                        @endforeach
                    </x-ui.select>

                    <x-ui.select label="Risco" name="risk_level">
                        @foreach ($risks as $risk)
                            <option value="{{ $risk->value }}">{{ $risk->label() }}</option>
                        @endforeach
                    </x-ui.select>

                    <x-ui.input label="Validade" name="expires_at" type="date" />
                    <x-ui.textarea name="notes" label="Notas" placeholder="Registre observações da avaliação." />

                    <x-ui.button type="submit" icon="save">Registrar</x-ui.button>
                </form>
            </x-ui.card>
        </div>
    </div>
</x-layouts.app>
