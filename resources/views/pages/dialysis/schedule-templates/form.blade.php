<x-layouts.app title="Escala HD" active="dialysis">
<form method="post" action="{{ $template->exists ? route('dialysis.schedule-templates.update',$template) : route('dialysis.schedule-templates.store') }}" class="space-y-4">
@csrf @if($template->exists) @method('put') @endif
<x-ui.card><h1 class="mb-4 text-xl font-bold">Escala fixa semanal</h1><div class="grid gap-3 md:grid-cols-2">
<x-ui.select name="patient_id" label="Paciente">@foreach($patients as $patient)<option value="{{ $patient->id }}" @selected(old('patient_id',$template->patient_id)===$patient->id)>{{ $patient->display_name }}</option>@endforeach</x-ui.select>
<x-ui.select name="recurrence_type" label="Recorrência">@foreach($recurrences as $recurrence)<option value="{{ $recurrence->value }}">{{ $recurrence->label() }}</option>@endforeach</x-ui.select>
<x-ui.input name="valid_from" type="date" label="Válida de" :value="old('valid_from',$template->valid_from?->toDateString() ?? today()->toDateString())"/>
<x-ui.select name="shift_id" label="Turno">@foreach($shifts as $shift)<option value="{{ $shift->id }}">{{ $shift->name }}</option>@endforeach</x-ui.select>
<x-ui.select name="room_id" label="Sala">@foreach($rooms as $room)<option value="{{ $room->id }}">{{ $room->name }}</option>@endforeach</x-ui.select>
<x-ui.input name="station_id" type="number" label="ID cadeira"/><x-ui.input name="machine_id" type="number" label="ID máquina"/>
</div><div class="mt-4 flex flex-wrap gap-3">@foreach([1=>'Seg',2=>'Ter',3=>'Qua',4=>'Qui',5=>'Sex',6=>'Sáb',7=>'Dom'] as $day=>$label)<label><input type="checkbox" name="weekdays[]" value="{{ $day }}" @checked(in_array($day,old('weekdays',$template->weekdays??[])))> {{ $label }}</label>@endforeach</div></x-ui.card>
<x-ui.button>Salvar escala</x-ui.button></form></x-layouts.app>
