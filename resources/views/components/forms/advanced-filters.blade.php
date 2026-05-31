@props(['action' => null, 'method' => 'GET', 'title' => 'Filtros avançados'])
<form method="{{ $method }}" action="{{ $action }}" {{ $attributes->merge(['class' => 'nc-card mb-4 p-4']) }}>
    <div class="flex flex-wrap items-end gap-3"><div class="mr-auto"><p class="text-sm font-semibold text-slate-900">{{ $title }}</p><p class="text-xs text-slate-500">Refine a consulta sem perder o contexto atual.</p></div>{{ $slot }}<button class="rounded bg-slate-950 px-4 py-2 text-sm font-semibold text-white">Aplicar filtros</button></div>
</form>
