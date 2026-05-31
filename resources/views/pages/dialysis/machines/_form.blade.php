@php($v = fn($key, $default = null) => old($key, $machine->$key ?? $default))
@php($date = fn($value) => $value instanceof \Illuminate\Support\Carbon ? $value->format('Y-m-d') : $value)
@php($dateTime = fn($value) => $value instanceof \Illuminate\Support\Carbon ? $value->format('Y-m-d\TH:i') : $value)
<div class="grid gap-6 xl:grid-cols-[1.1fr_0.9fr]">
    <div class="space-y-6">
        <x-ui.card title="Identificação">
            <div class="grid gap-4 md:grid-cols-2">
                <x-ui.input name="code" label="Código operacional" :value="$v('code')" required/>
                <x-ui.input name="name" label="Nome amigável" :value="$v('name')"/>
                <x-ui.input name="manufacturer" label="Fabricante" :value="$v('manufacturer')" required/>
                <x-ui.input name="model" label="Modelo" :value="$v('model')" required/>
                <x-ui.input name="serial_number" label="Número de série" :value="$v('serial_number')" required/>
                <x-ui.input name="asset_tag" label="Patrimônio" :value="$v('asset_tag')"/>
            </div>
        </x-ui.card>

        <x-ui.card title="Localização">
            <div class="grid gap-4 md:grid-cols-3">
                <x-ui.select name="sector_id" label="Setor"><option value="">Automático</option>@foreach($sectors as $sector)<option value="{{ $sector->id }}" @selected((int) $v('sector_id') === $sector->id)>{{ $sector->name }}</option>@endforeach</x-ui.select>
                <x-ui.select name="room_id" label="Sala"><option value="">Sem sala</option>@foreach($rooms as $room)<option value="{{ $room->id }}" @selected((int) $v('room_id') === $room->id)>{{ $room->name }}</option>@endforeach</x-ui.select>
                <x-ui.select name="station_id" label="Cadeira/posição"><option value="">Sem posição</option>@foreach($stations as $station)<option value="{{ $station->id }}" @selected((int) $v('station_id') === $station->id)>{{ $station->code }} · {{ $station->room?->name }}</option>@endforeach</x-ui.select>
            </div>
        </x-ui.card>

        <x-ui.card title="Dados técnicos">
            <div class="grid gap-4 md:grid-cols-3">
                <x-ui.input name="manufacture_year" type="number" label="Ano fabricação" :value="$v('manufacture_year')"/>
                <x-ui.input name="acquisition_date" type="date" label="Aquisição" :value="$date($v('acquisition_date'))"/>
                <x-ui.input name="installation_date" type="date" label="Instalação" :value="$date($v('installation_date'))"/>
                <x-ui.input name="software_version" label="Software" :value="$v('software_version')"/>
                <x-ui.input name="firmware_version" label="Firmware" :value="$v('firmware_version')"/>
            </div>
        </x-ui.card>
    </div>

    <div class="space-y-6">
        <x-ui.card title="Status operacional">
            <div class="grid gap-4">
                <x-ui.select name="status" label="Status">@foreach($statuses as $status)<option value="{{ $status->value }}" @selected($v('status', 'available') === $status->value)>{{ $status->label() }}</option>@endforeach</x-ui.select>
                <div class="grid gap-3 sm:grid-cols-3">
                    @foreach(['active' => 'Ativa', 'available' => 'Disponível', 'blocked' => 'Bloqueada'] as $field => $label)
                        <label class="flex items-center gap-2 text-sm font-semibold text-slate-700"><input type="hidden" name="{{ $field }}" value="0"><input type="checkbox" name="{{ $field }}" value="1" @checked((bool) $v($field, in_array($field, ['active', 'available'], true)))> {{ $label }}</label>
                    @endforeach
                </div>
                <x-ui.input name="block_reason" label="Motivo de bloqueio" :value="$v('block_reason')"/>
            </div>
        </x-ui.card>

        <x-ui.card title="Manutenção e calibração">
            <div class="grid gap-4 md:grid-cols-2">
                <x-ui.input name="last_preventive_maintenance_at" type="datetime-local" label="Última preventiva" :value="$dateTime($v('last_preventive_maintenance_at'))"/>
                <x-ui.input name="next_preventive_maintenance_at" type="datetime-local" label="Próxima preventiva" :value="$dateTime($v('next_preventive_maintenance_at'))"/>
                <x-ui.input name="last_corrective_maintenance_at" type="datetime-local" label="Última corretiva" :value="$dateTime($v('last_corrective_maintenance_at'))"/>
                <x-ui.input name="last_calibration_at" type="datetime-local" label="Última calibração" :value="$dateTime($v('last_calibration_at'))"/>
                <x-ui.input name="next_calibration_at" type="datetime-local" label="Próxima calibração" :value="$dateTime($v('next_calibration_at'))"/>
                <x-ui.input name="last_disinfection_at" type="datetime-local" label="Última desinfecção" :value="$dateTime($v('last_disinfection_at'))"/>
            </div>
        </x-ui.card>

        <x-ui.card title="Integração futura">
            <div class="grid gap-4">
                <label class="flex items-center gap-2 text-sm font-semibold text-slate-700"><input type="hidden" name="supports_tdms" value="0"><input type="checkbox" name="supports_tdms" value="1" @checked((bool) $v('supports_tdms'))> Preparada para TDMS</label>
                <x-ui.input name="integration_identifier" label="Identificador de integração" :value="$v('integration_identifier')"/>
                <x-ui.input name="network_address" label="Endereço de rede" :value="$v('network_address')"/>
                <x-ui.select name="communication_protocol" label="Protocolo">@foreach($protocols as $protocol)<option value="{{ $protocol->value }}" @selected($v('communication_protocol', 'none') === $protocol->value)>{{ $protocol->label() }}</option>@endforeach</x-ui.select>
            </div>
        </x-ui.card>
    </div>
</div>
<x-ui.card title="Observações">
    <div class="grid gap-4 md:grid-cols-2">
        <div><label class="text-sm font-semibold text-slate-700">Notas técnicas</label><textarea name="technical_notes" class="mt-1.5 min-h-28 w-full rounded-[var(--nc-radius-sm)] border border-slate-200 p-3 text-sm">{{ $v('technical_notes') }}</textarea></div>
        <div><label class="text-sm font-semibold text-slate-700">Notas operacionais</label><textarea name="operational_notes" class="mt-1.5 min-h-28 w-full rounded-[var(--nc-radius-sm)] border border-slate-200 p-3 text-sm">{{ $v('operational_notes') }}</textarea></div>
    </div>
</x-ui.card>
