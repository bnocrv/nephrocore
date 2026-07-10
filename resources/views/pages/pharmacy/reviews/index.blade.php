<x-layouts.app title="Fila de revisão farmacêutica" active="pharmacy">
    <div class="nc-page-stack">
        <x-ui.page-intro
            icon="pill"
            title="Revisões farmacêuticas"
            description="Acompanhe prescrições que exigem avaliação clínica farmacêutica."
        />

        <div class="grid gap-3">
            @forelse ($reviews as $review)
                <a href="{{ route('pharmacy.reviews.show', $review) }}" class="rounded-[var(--nc-radius-md)] border border-slate-200 bg-white p-4">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <span>
                            <span class="block font-semibold text-slate-950">{{ $review->patient?->display_name }}</span>
                            <span class="mt-1 block text-xs text-slate-500">{{ $review->prescription?->prescription_number }}</span>
                        </span>
                        <span class="flex flex-wrap gap-2">
                            <x-pharmacy.review-status-badge :status="$review->status" />
                            <x-pharmacy.pharmacy-risk-badge :risk="$review->risk_level" />
                        </span>
                    </div>
                </a>
            @empty
                <x-ui.empty-state title="Fila vazia" description="Revisões farmacêuticas pendentes aparecerão nesta tela." icon="pill" />
            @endforelse
        </div>

        {{ $reviews->links() }}
    </div>
</x-layouts.app>
