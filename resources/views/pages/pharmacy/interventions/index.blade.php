<x-layouts.app title="Intervenções farmacêuticas" active="pharmacy">
    <div class="space-y-2">
        @foreach ($interventions as $intervention)
            <x-pharmacy.intervention-card :intervention="$intervention" />
        @endforeach
    </div>

    {{ $interventions->links() }}
</x-layouts.app>
