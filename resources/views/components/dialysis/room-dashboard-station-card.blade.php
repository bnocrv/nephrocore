@props(['station'])

@php
    $status = $station['composite_status']['value'] ?? 'available';
    $tone = [
        'available' => 'border-emerald-200 bg-emerald-50/30',
        'waiting_patient' => 'border-blue-200 bg-blue-50/30',
        'in_session' => 'border-teal-200 bg-teal-50/30',
        'attention' => 'border-amber-300 bg-amber-50/40',
        'critical' => 'border-red-300 bg-red-50/50',
        'completed' => 'border-slate-200 bg-slate-50',
        'maintenance' => 'border-violet-200 bg-violet-50/35',
        'blocked' => 'border-zinc-300 bg-zinc-100/60',
        'offline' => 'border-zinc-300 bg-zinc-50',
    ][$status] ?? 'border-slate-200 bg-white';
@endphp

<article class="min-h-[236px] rounded-lg border p-4 shadow-sm {{ $tone }}" data-station-card data-station-id="{{ $station['station']['id'] }}" data-status="{{ $status }}">
    <div class="flex items-start justify-between gap-3">
        <div>
            <p class="text-xs font-bold uppercase text-slate-500">{{ $station['room']['code'] ?? 'Sala' }}</p>
            <h3 class="text-lg font-bold text-slate-950">{{ $station['station']['code'] }}</h3>
        </div>
        <x-dialysis.station-composite-status-badge :status="$station['composite_status']" />
    </div>

    <div class="mt-3 space-y-2 text-sm">
        @if($station['session'])
            <p class="truncate font-semibold text-slate-950" data-station-patient>{{ $station['patient']['display_name'] ?? 'Paciente' }}</p>
            <p class="text-slate-500">Máquina <span data-station-machine>{{ $station['machine']['code'] ?? 'ausente' }}</span> · Sessão {{ $station['session']['number'] }}</p>
            <div class="grid grid-cols-3 gap-2">
                <div class="rounded-md bg-white/80 p-2 ring-1 ring-slate-200"><p class="text-[11px] font-bold uppercase text-slate-500">Tempo</p><p class="font-bold" data-station-elapsed>{{ $station['session']['elapsed_minutes'] ?? '-' }} min</p></div>
                <div class="rounded-md bg-white/80 p-2 ring-1 ring-slate-200"><p class="text-[11px] font-bold uppercase text-slate-500">PA</p><p class="font-bold" data-station-bp>{{ $station['latest_snapshot']['systolic_bp'] ?? '-' }}/{{ $station['latest_snapshot']['diastolic_bp'] ?? '-' }}</p></div>
                <div class="rounded-md bg-white/80 p-2 ring-1 ring-slate-200"><p class="text-[11px] font-bold uppercase text-slate-500">FC</p><p class="font-bold" data-station-hr>{{ $station['latest_snapshot']['heart_rate'] ?? '-' }}</p></div>
            </div>
            <div class="flex flex-wrap gap-2 text-xs font-semibold">
                <span class="rounded-full bg-white px-2 py-1 ring-1 ring-slate-200" data-station-uf>UF {{ $station['session']['achieved_ultrafiltration'] ?? '0' }}</span>
                <span class="rounded-full bg-white px-2 py-1 ring-1 ring-slate-200" data-station-rx>{{ $station['session']['prescription_applied'] ? 'Prescrição aplicada' : 'Sem prescrição aplicada' }}</span>
                <span class="rounded-full bg-white px-2 py-1 ring-1 ring-slate-200">Kt/V {{ $station['session']['indicator']['ktv_daugirdas'] ?? '—' }}</span>
                <span class="rounded-full {{ ($station['session']['indicator']['lab_data_pending'] ?? true) ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800' }} px-2 py-1">{{ ($station['session']['indicator']['lab_data_pending'] ?? true) ? 'Lab pendente' : ($station['session']['indicator']['status_label'] ?? 'Adequação') }}</span>
                @if($station['session']['prescription_override'])<span class="rounded-full bg-amber-100 px-2 py-1 text-amber-800">Override</span>@endif
            </div>
        @else
            <p class="font-semibold text-slate-800">Livre para operação</p>
            <p class="text-slate-500">{{ $station['machine']['name'] ?? 'Sem máquina vinculada' }}</p>
            <p class="text-xs leading-5 text-slate-500">{{ $station['station']['resources'] }}</p>
        @endif
    </div>

    <div class="mt-4 flex items-center justify-between gap-3">
        <div class="flex flex-wrap gap-1.5 text-xs font-bold">
            @if(count($station['active_alerts']))<span class="rounded-full bg-amber-100 px-2 py-1 text-amber-800">{{ count($station['active_alerts']) }} alerta(s)</span>@endif
            @if(count($station['critical_events']))<span class="rounded-full bg-red-100 px-2 py-1 text-red-700">{{ count($station['critical_events']) }} crítico(s)</span>@endif
            @if($station['station']['isolation_capable'])<span class="rounded-full bg-blue-100 px-2 py-1 text-blue-700">Isolamento</span>@endif
        </div>
        @if($station['session'] && $station['actions_available']['view_session'])
            <div class="flex gap-2">
                <button type="button" class="inline-flex h-8 items-center rounded-md border border-slate-200 bg-white px-3 text-xs font-bold text-slate-700 hover:bg-slate-50" data-quick-view-url="{{ route('dialysis.room-dashboard.sessions.quick-view', $station['session']['id']) }}">Resumo</button>
                <a class="inline-flex h-8 items-center rounded-md border border-slate-200 bg-white px-3 text-xs font-bold text-slate-700 hover:bg-slate-50" href="{{ route('dialysis.sessions.show', $station['session']['id']) }}" data-session-link>Ver sessão</a>
            </div>
        @endif
    </div>
</article>
