@props(['map'])
<div class="space-y-6">
@foreach($map as $roomMap)
    @php($room = $roomMap['room'])
    <section class="rounded-[var(--nc-radius)] border border-slate-200 bg-white p-5 shadow-sm">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3"><div><h2 class="text-base font-semibold text-slate-950">{{ $room->name }}</h2><p class="text-sm text-slate-500">{{ $room->display_type }} · {{ $room->sector?->name ?? 'Sem setor' }}</p></div><x-dialysis.room-status-badge :status="$room->status"/></div>
        <div class="space-y-3">
            @foreach($roomMap['stations'] as $row => $stations)
                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4 xl:grid-cols-6">
                    @foreach($stations as $station)
                        <a href="{{ route('dialysis.stations.show', $station) }}" class="rounded-[var(--nc-radius-sm)] border p-3 transition hover:-translate-y-0.5 hover:shadow-md {{ $station->isolation_capable ? 'border-red-200 bg-red-50' : ($station->available ? 'border-emerald-200 bg-emerald-50' : 'border-slate-200 bg-slate-50') }}">
                            <div class="flex items-center justify-between"><strong class="text-sm text-slate-950">{{ $station->code }}</strong><x-dialysis.station-status-badge :status="$station->status"/></div>
                            <p class="mt-2 text-xs text-slate-600">{{ $station->display_type }} · Nº {{ $station->station_number }}</p>
                            <p class="mt-1 text-xs text-slate-500">{{ $station->resource_summary }}</p>
                            @if($station->machine)
                                <div class="mt-3 rounded-[var(--nc-radius-sm)] border border-white/70 bg-white/[.07]0 p-2">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="truncate text-xs font-semibold text-slate-800">{{ $station->machine->code }}</span>
                                        <x-dialysis.machine-status-badge :status="$station->machine->status"/>
                                    </div>
                                    <p class="mt-1 truncate text-xs text-slate-500">{{ $station->machine->manufacturer }} {{ $station->machine->model }}</p>
                                    <div class="mt-2 flex flex-wrap gap-1">
                                        @if($station->machine->supports_tdms)<span class="rounded bg-blue-100 px-1.5 py-0.5 text-[10px] font-semibold text-blue-700">TDMS</span>@endif
                                        @if($station->machine->blocked)<span class="rounded bg-red-100 px-1.5 py-0.5 text-[10px] font-semibold text-red-700">Bloqueada</span>@endif
                                        @if(($station->machine->next_preventive_maintenance_at && $station->machine->next_preventive_maintenance_at->isPast()) || ($station->machine->next_calibration_at && $station->machine->next_calibration_at->isPast()))<span class="rounded bg-amber-100 px-1.5 py-0.5 text-[10px] font-semibold text-amber-700">Vencimento</span>@endif
                                    </div>
                                </div>
                            @else
                                <p class="mt-3 text-xs font-semibold text-slate-400">Sem máquina vinculada</p>
                            @endif
                        </a>
                    @endforeach
                </div>
            @endforeach
        </div>
    </section>
@endforeach
</div>
