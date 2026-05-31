<x-layouts.app title="Prescrições dialíticas" active="dialysis">
    <div class="space-y-6">
        <header class="flex flex-wrap items-end justify-between gap-3">
            <div><p class="text-xs font-semibold uppercase text-slate-500">Paciente</p><h1 class="text-2xl font-semibold text-slate-950">{{ $patient->display_name }}</h1><p class="text-sm text-slate-500">Prescrição dialítica versionada, auditável e aplicável às sessões HD.</p></div>
            <x-ui.button :href="route('dialysis.patients.prescriptions.create', $patient)" icon="plus">Nova prescrição</x-ui.button>
        </header>
        <div class="grid gap-4 md:grid-cols-4">
            <x-ui.stat-card label="Total" :value="$summary['total']" icon="clipboard-list"/>
            <x-ui.stat-card label="Atual" :value="$summary['current']" icon="check-circle"/>
            <x-ui.stat-card label="Expiradas" :value="$summary['expired']" icon="alert-triangle"/>
            <x-ui.stat-card label="Revisão" :value="$summary['review']" icon="shield-alert"/>
        </div>
        <x-ui.card>
            <form class="grid gap-3 md:grid-cols-5">
                <x-ui.select name="status" label="Status"><option value="">Todos</option>@foreach($statuses as $status)<option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>@endforeach</x-ui.select>
                <label class="flex items-center gap-2 pt-7 text-sm"><input type="checkbox" name="current" value="1" @checked(request('current'))> Atual</label>
                <label class="flex items-center gap-2 pt-7 text-sm"><input type="checkbox" name="expired" value="1" @checked(request('expired'))> Expirada</label>
                <label class="flex items-center gap-2 pt-7 text-sm"><input type="checkbox" name="review" value="1" @checked(request('review'))> Revisão</label>
                <div class="flex items-end"><x-ui.button icon="search">Filtrar</x-ui.button></div>
            </form>
        </x-ui.card>
        <div class="grid gap-4 xl:grid-cols-2">
            @foreach($prescriptions as $prescription)
                <a href="{{ route('dialysis.patients.prescriptions.show', [$patient, $prescription]) }}"><x-dialysis.dialysis-prescription-card :prescription="$prescription"/></a>
            @endforeach
        </div>
        {{ $prescriptions->links() }}
    </div>
</x-layouts.app>
