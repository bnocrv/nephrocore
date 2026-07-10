<x-layouts.app title="Revisão farmacêutica" active="pharmacy">
    <div class="nc-page-stack">
        <x-ui.page-intro
            icon="pill"
            title="Revisão farmacêutica"
            description="Analise risco, notas clínicas e intervenções vinculadas."
        >
            <x-pharmacy.review-status-badge :status="$review->status" />
            <x-pharmacy.pharmacy-risk-badge :risk="$review->risk_level" />
        </x-ui.page-intro>

        <x-ui.card title="Notas clínicas">
            <p class="whitespace-pre-line text-sm leading-6 text-slate-600">{{ $review->clinical_notes ?: 'Sem notas clínicas registradas.' }}</p>
        </x-ui.card>

        <div class="flex flex-wrap gap-2">
            <form method="POST" action="{{ route('pharmacy.reviews.approve', $review) }}">
                @csrf
                @method('PATCH')
                <x-ui.button type="submit" icon="check">Aprovar</x-ui.button>
            </form>
            <form method="POST" action="{{ route('pharmacy.reviews.reject', $review) }}">
                @csrf
                @method('PATCH')
                <x-ui.button type="submit" variant="danger" icon="x">Rejeitar</x-ui.button>
            </form>
        </div>

        <x-ui.card title="Intervenções">
            <div class="grid gap-3">
                @forelse ($review->interventions as $intervention)
                    <x-pharmacy.intervention-card :intervention="$intervention" />
                @empty
                    <x-ui.empty-state title="Sem intervenções" description="Intervenções registradas para esta revisão aparecerão aqui." icon="pill" />
                @endforelse
            </div>
        </x-ui.card>
    </div>
</x-layouts.app>
