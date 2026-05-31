@props(['machine'])
<article class="rounded-[var(--nc-radius)] border border-slate-200 bg-white p-5 shadow-sm">
    <div class="flex items-start justify-between gap-3">
        <div>
            <h3 class="text-base font-semibold text-slate-950">{{ $machine->display_name }}</h3>
            <p class="mt-1 text-sm text-slate-500">{{ $machine->code }} · Série {{ $machine->serial_number }}</p>
        </div>
        <x-dialysis.machine-status-badge :status="$machine->status"/>
    </div>
    <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-2">
        <div><dt class="text-slate-500">Local</dt><dd class="font-semibold text-slate-800">{{ $machine->location_label }}</dd></div>
        <div><dt class="text-slate-500">Disponibilidade</dt><dd><x-dialysis.machine-availability-badge :machine="$machine"/></dd></div>
        <div><dt class="text-slate-500">Manutenção</dt><dd class="font-semibold text-slate-800">{{ $machine->maintenance_status }}</dd></div>
        <div><dt class="text-slate-500">Calibração</dt><dd class="font-semibold text-slate-800">{{ $machine->calibration_status }}</dd></div>
    </dl>
    @if($machine->supports_tdms)<p class="mt-3 text-xs font-semibold text-blue-700">Preparada para integração TDMS futura</p>@endif
</article>
