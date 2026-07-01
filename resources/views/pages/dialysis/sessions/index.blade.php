<x-layouts.app title="Sessões HD" active="dialysis">
    <div class="space-y-6">
        <x-ui.page-intro eyebrow="Operação HD" title="Sessões de hemodiálise" description="Acompanhe agenda, sala, máquina, prescrição aplicada e intercorrências do dia." icon="heart-pulse">
            <x-ui.button :href="route('dialysis.sessions.board')" variant="secondary" icon="layout-grid">Board</x-ui.button>
            <x-ui.button :href="route('dialysis.sessions.create')" icon="plus">Nova sessão</x-ui.button>
        </x-ui.page-intro>

        <div class="grid gap-4 md:grid-cols-6"><x-ui.stat-card label="Hoje" :value="$summary['today']" icon="calendar"/><x-ui.stat-card label="Aguardando" :value="$summary['waiting']" icon="clock"/><x-ui.stat-card label="Em andamento" :value="$summary['in_progress']" icon="activity"/><x-ui.stat-card label="Finalizadas" :value="$summary['completed']" icon="check-circle"/><x-ui.stat-card label="Intercorrência" :value="$summary['with_incident']" icon="alert-triangle"/><x-ui.stat-card label="Revisão" :value="$summary['review']" icon="shield-alert"/></div>
        <x-ui.filter-bar>
            <x-ui.input name="date" type="date" label="Data" :value="request('date', now()->toDateString())" class="md:col-span-2"/>
            <x-ui.select name="shift" label="Turno" class="md:col-span-2"><option value="">Todos</option>@foreach($shifts as $shift)<option value="{{ $shift->value }}" @selected(request('shift')===$shift->value)>{{ $shift->label() }}</option>@endforeach</x-ui.select>
            <x-ui.select name="status" label="Status" class="md:col-span-2"><option value="">Todos</option>@foreach($statuses as $status)<option value="{{ $status->value }}" @selected(request('status')===$status->value)>{{ $status->label() }}</option>@endforeach</x-ui.select>
            <x-ui.select name="room_id" label="Sala" class="md:col-span-2"><option value="">Todas</option>@foreach($rooms as $room)<option value="{{ $room->id }}" @selected((int)request('room_id')===$room->id)>{{ $room->name }}</option>@endforeach</x-ui.select>
            <x-ui.input name="patient" label="Paciente" :value="request('patient')" class="md:col-span-3"/>
            <div class="flex items-end md:col-span-1"><x-ui.button icon="search">Filtrar</x-ui.button></div>
        </x-ui.filter-bar>
        <x-ui.table :columns="['Paciente','Data','Local','Máquina','Status','Prescrição','Ações']">@foreach($sessions as $session)<tr class="hover:bg-slate-50/80"><td class="font-semibold">{{ $session->patient?->display_name }}</td><td>{{ $session->session_date?->format('d/m/Y') }} · {{ $session->display_shift }}</td><td>{{ $session->room?->name }} · {{ $session->station?->code }}</td><td>{{ $session->machine?->display_name }}</td><td><x-dialysis.session-status-badge :status="$session->status"/></td><td>{{ $session->sessionPrescription ? 'Aplicada' : 'Pendente' }}</td><td><x-ui.button size="sm" variant="secondary" :href="route('dialysis.sessions.show', $session)">Abrir</x-ui.button></td></tr>@endforeach</x-ui.table>
        {{ $sessions->links() }}
    </div>
</x-layouts.app>
