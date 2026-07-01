<x-layouts.app title="{{ $intervention->title }}" active="pharmacy">
    <div class="grid gap-5 lg:grid-cols-[minmax(0,0.8fr)_minmax(0,1fr)]">
        <x-ui.page-intro
            icon="pill"
            title="{{ $intervention->title }}"
            description="Registre desfecho e mantenha a intervenção rastreável."
        >
            <x-pharmacy.intervention-status-badge :status="$intervention->status" />
        </x-ui.page-intro>

        <x-ui.card title="Intervenção">
            <p class="text-sm leading-6 text-slate-700">{{ $intervention->description }}</p>
            <p class="mt-3 rounded-[var(--nc-radius-sm)] bg-slate-50 p-3 text-sm leading-6 text-slate-600">{{ $intervention->recommendation }}</p>

            <form method="POST" action="{{ route('pharmacy.interventions.resolve', $intervention) }}" class="mt-4 space-y-4">
                @csrf
                @method('PATCH')

                <x-ui.textarea name="outcome" label="Desfecho" placeholder="Descreva o resultado da intervenção." />
                <x-ui.button type="submit" icon="check">Resolver</x-ui.button>
            </form>
        </x-ui.card>
    </div>
</x-layouts.app>
