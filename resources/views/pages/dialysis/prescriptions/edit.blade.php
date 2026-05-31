<x-layouts.app title="Editar prescrição dialítica" active="dialysis">
    <div class="space-y-6"><header><p class="text-xs font-semibold uppercase text-slate-500">{{ $patient->display_name }}</p><h1 class="text-2xl font-semibold text-slate-950">Editar prescrição dialítica</h1></header><form method="POST" action="{{ route('dialysis.patients.prescriptions.update', [$patient, $prescription]) }}">@include('pages.dialysis.prescriptions._form')</form></div>
</x-layouts.app>
