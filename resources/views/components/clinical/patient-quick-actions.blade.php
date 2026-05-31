@props(['patient', 'units' => collect()])

<x-ui.card title="Ações Clínico-Administrativas" subtitle="Operações protegidas por RBAC e auditoria.">
    <div class="space-y-3">
        @can('update', $patient)
            <x-ui.button :href="route('clinical.patients.edit', $patient)" variant="secondary" icon="pencil" class="w-full">Editar cadastro</x-ui.button>
        @endcan
        @can('activate', $patient)
            <form method="POST" action="{{ route('clinical.patients.activate', $patient) }}">@csrf @method('PATCH')<x-ui.button type="submit" variant="secondary" icon="check-circle" class="w-full">Ativar</x-ui.button></form>
        @endcan
        @can('deactivate', $patient)
            <form method="POST" action="{{ route('clinical.patients.deactivate', $patient) }}">@csrf @method('PATCH')<x-ui.button type="submit" variant="secondary" icon="minus" class="w-full">Desativar</x-ui.button></form>
        @endcan
        @can('transfer', $patient)
            <form method="POST" action="{{ route('clinical.patients.transfer', $patient) }}" class="space-y-2">
                @csrf @method('PATCH')
                <x-ui.select name="unit_id" label="Transferir para">
                    @foreach ($units as $unit)
                        <option value="{{ $unit->id }}">{{ $unit->name }}</option>
                    @endforeach
                </x-ui.select>
                <x-ui.button type="submit" variant="secondary" icon="building-2" class="w-full">Transferir</x-ui.button>
            </form>
        @endcan
        @can('markDeceased', $patient)
            <form method="POST" action="{{ route('clinical.patients.mark-deceased', $patient) }}">@csrf @method('PATCH')<x-ui.button type="submit" variant="danger" icon="alert-triangle" class="w-full">Registrar óbito</x-ui.button></form>
        @endcan
    </div>
</x-ui.card>
