<x-layouts.app title="Editar Consulta" active="clinical">
    <form method="POST" action="{{ route('clinical.appointments.update', $appointment) }}" class="space-y-6">@csrf @method('PUT')<header><p class="text-xs font-semibold uppercase text-slate-500">{{ $appointment->appointment_number }}</p><h1 class="text-2xl font-semibold">Editar consulta</h1></header>@include('pages.clinical.appointments._form')<x-ui.button icon="save">Salvar</x-ui.button></form>
</x-layouts.app>
