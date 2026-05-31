@props(['stations'])

<section class="space-y-4" data-room-dashboard-map>
    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4" data-stations-grid>
        @forelse($stations as $station)
            <x-dialysis.room-dashboard-station-card :station="$station" />
        @empty
            <x-ui.empty-state icon="layout-grid" title="Nenhuma estação encontrada" description="Ajuste sala, turno ou filtros para visualizar o mapa operacional." />
        @endforelse
    </div>
</section>
