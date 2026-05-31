<x-layouts.app title="Execuções de Checklist" active="clinical">
    <div class="space-y-6">
        <header><p class="text-xs font-semibold uppercase text-slate-500">Enfermagem</p><h1 class="text-2xl font-semibold">Pendências e execuções</h1></header>
        <div class="grid gap-4 md:grid-cols-4">@foreach($summary as $label => $value)<x-ui.card><p class="text-xs font-semibold uppercase text-slate-500">{{ str($label)->replace('_', ' ')->headline() }}</p><p class="mt-1 text-2xl font-semibold">{{ $value }}</p></x-ui.card>@endforeach</div>
        <x-ui.card><form method="POST" action="{{ route('clinical.nursing.checklists.runs.store') }}" class="grid gap-3 md:grid-cols-4">@csrf<select name="template_id" class="rounded border-slate-300 md:col-span-2">@foreach($templates as $template)<option value="{{ $template->id }}">{{ $template->name }}</option>@endforeach</select><input name="unit_id" value="{{ session('current_unit_id') }}" class="rounded border-slate-300" placeholder="Unidade"><x-ui.button icon="play">Iniciar checklist</x-ui.button></form></x-ui.card>
        <div class="grid gap-4 lg:grid-cols-2">@foreach($runs as $run)<x-clinical.nursing-checklist-card :run="$run"/>@endforeach</div>
        {{ $runs->links() }}
    </div>
</x-layouts.app>
