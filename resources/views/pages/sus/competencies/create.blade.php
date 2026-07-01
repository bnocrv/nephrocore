<x-layouts.app title="Abrir competência SUS" active="sus">
    <div class="grid gap-5 lg:grid-cols-[minmax(0,0.75fr)_minmax(0,1fr)]">
        <x-ui.page-intro
            icon="calendar-check"
            title="Nova competência"
            description="Informe mês e ano para liberar a produção SUS do período."
        />

        <x-ui.card title="Dados da competência" subtitle="A competência criada ficará disponível para APACs, BPAs e faturamentos.">
            <form method="post" action="{{ route('sus.competencies.store') }}" class="grid gap-4 sm:grid-cols-2">
                @csrf

                <x-ui.input label="Mês" name="month" type="number" min="1" max="12" :value="old('month', now()->month)" />
                <x-ui.input label="Ano" name="year" type="number" :value="old('year', now()->year)" />

                <div class="sm:col-span-2">
                    <x-ui.button type="submit" icon="plus">Abrir competência</x-ui.button>
                </div>
            </form>
        </x-ui.card>
    </div>
</x-layouts.app>
