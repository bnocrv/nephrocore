<x-layouts.app title="Competências SUS" active="sus">
    <x-slot:actions>
        <x-ui.button :href="route('sus.competencies.create')" icon="plus">Abrir competência</x-ui.button>
    </x-slot:actions>

    <div class="nc-page-stack">
        <x-ui.page-intro
            icon="calendar-check"
            title="Competências SUS"
            description="Acompanhe competências abertas, produção vinculada e faturamentos gerados."
        />

        <x-ui.table :columns="['Referência', 'Status', 'APACs', 'Faturamentos']">
            @forelse ($competencies as $competency)
                <tr>
                    <td>
                        <a class="font-semibold text-blue-700 hover:text-blue-900" href="{{ route('sus.competencies.show', $competency) }}">
                            {{ $competency->reference }}
                        </a>
                    </td>
                    <td><x-sus.competency-status-badge :status="$competency->status" /></td>
                    <td class="font-semibold text-slate-800">{{ $competency->apacs()->count() }}</td>
                    <td class="font-semibold text-slate-800">{{ $competency->billings()->count() }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="4">
                        <x-ui.empty-state title="Nenhuma competência aberta" description="Abra uma competência para iniciar a organização da produção SUS." icon="calendar-check" />
                    </td>
                </tr>
            @endforelse
        </x-ui.table>

        {{ $competencies->links() }}
    </div>
</x-layouts.app>
