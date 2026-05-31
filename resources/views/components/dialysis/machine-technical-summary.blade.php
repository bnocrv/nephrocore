@props(['machine'])
<x-ui.card title="Ficha técnica">
    <dl class="grid gap-4 text-sm md:grid-cols-3">
        <div><dt class="text-slate-500">Fabricante</dt><dd class="font-semibold text-slate-900">{{ $machine->manufacturer }}</dd></div>
        <div><dt class="text-slate-500">Modelo</dt><dd class="font-semibold text-slate-900">{{ $machine->model }}</dd></div>
        <div><dt class="text-slate-500">Série</dt><dd class="font-semibold text-slate-900">{{ $machine->serial_number }}</dd></div>
        <div><dt class="text-slate-500">Patrimônio</dt><dd class="font-semibold text-slate-900">{{ $machine->asset_tag ?: '-' }}</dd></div>
        <div><dt class="text-slate-500">Software</dt><dd class="font-semibold text-slate-900">{{ $machine->software_version ?: '-' }}</dd></div>
        <div><dt class="text-slate-500">Firmware</dt><dd class="font-semibold text-slate-900">{{ $machine->firmware_version ?: '-' }}</dd></div>
    </dl>
</x-ui.card>
