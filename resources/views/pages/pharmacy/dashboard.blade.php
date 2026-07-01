<x-layouts.app title="Farmácia Clínica" active="pharmacy">
    <div class="space-y-5">
        <x-ui.page-intro eyebrow="Assistência farmacêutica" title="Farmácia Clínica" description="Monitore revisões, dispensações, intervenções e disponibilidade de medicamentos." icon="pill">
            <x-ui.button :href="route('pharmacy.dispensations.create')" icon="plus">Nova dispensação</x-ui.button>
            <x-ui.button :href="route('pharmacy.dispensations.index')" variant="secondary" icon="list-checks">Dispensações</x-ui.button>
        </x-ui.page-intro>

        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            @foreach([
                'pending_reviews' => ['label' => 'Revisões pendentes', 'tone' => 'warning'],
                'prescriptions_with_alerts' => ['label' => 'Prescrições com alerta', 'tone' => 'danger'],
                'pending_dispensations' => ['label' => 'Dispensações pendentes', 'tone' => 'primary'],
                'today_dispensations' => ['label' => 'Dispensações do dia', 'tone' => 'success'],
                'open_interventions' => ['label' => 'Intervenções abertas', 'tone' => 'warning'],
                'unavailable_medications' => ['label' => 'Medicamentos indisponíveis', 'tone' => 'danger'],
                'controlled_dispensed' => ['label' => 'Controlados dispensados', 'tone' => 'neutral'],
                'pending_reconciliations' => ['label' => 'Conciliações pendentes', 'tone' => 'primary'],
            ] as $k => $meta)
                <x-ui.stat-card :label="$meta['label']" :value="$metrics[$k] ?? 0" :tone="$meta['tone']" />
            @endforeach
        </div>
    </div>
</x-layouts.app>
