<x-layouts.app title="Calendário Médico" active="clinical">
    <div class="space-y-6">
        <header><p class="text-xs font-semibold uppercase text-slate-500">Calendário</p><h1 class="text-2xl font-semibold">Semana de {{ $date->format('d/m/Y') }}</h1></header>
        <div class="grid gap-3 md:grid-cols-7">@foreach(range(0,6) as $offset) @php($day = $date->copy()->startOfWeek()->addDays($offset)) <x-clinical.appointment-calendar-day :day="$day" :appointments="$appointments->get($day->toDateString(), collect())"/> @endforeach</div>
    </div>
</x-layouts.app>
