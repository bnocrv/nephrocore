<x-layouts.app title="Máquinas HD" active="dialysis">
    <div class="space-y-6">
        <header class="flex flex-wrap items-end justify-between gap-3">
            <div><p class="text-xs font-semibold uppercase text-slate-500">Controle técnico-operacional</p><h1 class="mt-1 text-2xl font-semibold text-slate-950">Máquinas de hemodiálise</h1><p class="mt-1 text-sm text-slate-500">Status, manutenção, calibração, localização e preparo para TDMS futuro.</p></div>
            <div class="flex gap-2"><x-ui.button :href="route('dialysis.machines.maintenance')" variant="secondary" icon="wrench">Manutenção</x-ui.button><x-ui.button :href="route('dialysis.machines.create')" icon="plus">Nova máquina</x-ui.button></div>
        </header>
        <div class="grid gap-4 md:grid-cols-3 xl:grid-cols-6">
            <x-ui.stat-card label="Ativas" :value="$summary['total']" icon="cpu"/>
            <x-ui.stat-card label="Disponíveis" :value="$summary['available']" icon="check-circle"/>
            <x-ui.stat-card label="Bloqueadas" :value="$summary['blocked']" icon="lock"/>
            <x-ui.stat-card label="Preventiva vencida" :value="$summary['maintenance_due']" icon="wrench"/>
            <x-ui.stat-card label="Calibração vencida" :value="$summary['calibration_due']" icon="gauge"/>
            <x-ui.stat-card label="TDMS" :value="$summary['tdms']" icon="network"/>
        </div>
        <x-ui.card>
            <form class="grid gap-3 md:grid-cols-5">
                <x-ui.input name="search" label="Busca" :value="request('search')"/>
                <x-ui.select name="status" label="Status"><option value="">Todos</option>@foreach($statuses as $status)<option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>@endforeach</x-ui.select>
                <x-ui.select name="room_id" label="Sala"><option value="">Todas</option>@foreach($rooms as $room)<option value="{{ $room->id }}" @selected((int) request('room_id') === $room->id)>{{ $room->name }}</option>@endforeach</x-ui.select>
                <x-ui.select name="manufacturer" label="Fabricante"><option value="">Todos</option>@foreach($manufacturers as $manufacturer)<option value="{{ $manufacturer }}" @selected(request('manufacturer') === $manufacturer)>{{ $manufacturer }}</option>@endforeach</x-ui.select>
                <div class="flex items-end"><x-ui.button icon="search">Filtrar</x-ui.button></div>
                <label class="flex items-center gap-2 text-sm font-semibold text-slate-700"><input type="checkbox" name="maintenance_due" value="1" @checked(request('maintenance_due'))> Manutenção vencida</label>
                <label class="flex items-center gap-2 text-sm font-semibold text-slate-700"><input type="checkbox" name="calibration_due" value="1" @checked(request('calibration_due'))> Calibração vencida</label>
                <label class="flex items-center gap-2 text-sm font-semibold text-slate-700"><input type="checkbox" name="tdms" value="1" @checked(request('tdms'))> TDMS</label>
            </form>
        </x-ui.card>
        <x-ui.table :columns="['Máquina','Local','Status','Disponibilidade','Manutenção','Calibração','TDMS','Ações']">
            @foreach($machines as $machine)
                <tr>
                    <td class="px-5 py-4"><a href="{{ route('dialysis.machines.show', $machine) }}" class="font-semibold text-slate-950">{{ $machine->display_name }}</a><p class="text-xs text-slate-500">{{ $machine->serial_number }}</p></td>
                    <td class="px-5 py-4">{{ $machine->location_label }}</td>
                    <td class="px-5 py-4"><x-dialysis.machine-status-badge :status="$machine->status"/></td>
                    <td class="px-5 py-4"><x-dialysis.machine-availability-badge :machine="$machine"/></td>
                    <td class="px-5 py-4 text-sm">{{ $machine->maintenance_status }}</td>
                    <td class="px-5 py-4 text-sm">{{ $machine->calibration_status }}</td>
                    <td class="px-5 py-4">{{ $machine->supports_tdms ? 'Sim' : 'Não' }}</td>
                    <td class="px-5 py-4"><x-ui.button size="sm" variant="secondary" :href="route('dialysis.machines.show', $machine)">Abrir</x-ui.button></td>
                </tr>
            @endforeach
        </x-ui.table>
        {{ $machines->links() }}
    </div>
</x-layouts.app>
