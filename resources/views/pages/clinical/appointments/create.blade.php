<x-layouts.app title="Agendar Consulta" active="clinical">
    <form method="POST" action="{{ route('clinical.appointments.store') }}" class="space-y-6">@csrf<header><p class="text-xs font-semibold uppercase text-slate-500">Nova consulta</p><h1 class="text-2xl font-semibold">Agendar atendimento</h1></header>@include('pages.clinical.appointments._form')<x-ui.button icon="save">Agendar</x-ui.button></form>
</x-layouts.app>
