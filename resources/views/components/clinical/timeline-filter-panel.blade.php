@props(['patient', 'filters' => [], 'categories' => [], 'types' => [], 'severities' => [], 'visibilities' => [], 'filterOptions' => []])

<x-ui.card padding="p-4">
    <form method="GET" action="{{ route('clinical.patients.timeline.index', $patient) }}" class="grid gap-3 lg:grid-cols-6">
        <input type="hidden" name="mode" value="{{ $filters['mode'] ?? request('mode', 'detailed') }}">
        <input name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Buscar na timeline" class="lg:col-span-2 rounded-[var(--nc-radius-sm)] border border-[var(--nc-border)] px-3 py-2 text-sm">
        <select name="group_by" class="rounded-[var(--nc-radius-sm)] border border-[var(--nc-border)] px-3 py-2 text-sm">
            @foreach(['day' => 'Por dia', 'month' => 'Por mês', 'episode' => 'Por episódio', 'category' => 'Por categoria', 'source' => 'Por origem', 'severity' => 'Por severidade', 'pinned' => 'Fixados', 'attention' => 'Atenção'] as $key => $label)
                <option value="{{ $key }}" @selected(($filters['group_by'] ?? 'day') === $key)>{{ $label }}</option>
            @endforeach
        </select>
        <select name="category" class="rounded-[var(--nc-radius-sm)] border border-[var(--nc-border)] px-3 py-2 text-sm">
            <option value="">Categoria</option>
            @foreach($categories as $category)<option value="{{ $category->value }}" @selected(($filters['category'] ?? '') === $category->value)>{{ $category->label() }}</option>@endforeach
        </select>
        <select name="event_type" class="rounded-[var(--nc-radius-sm)] border border-[var(--nc-border)] px-3 py-2 text-sm">
            <option value="">Tipo</option>
            @foreach($types as $type)<option value="{{ $type->value }}" @selected(($filters['event_type'] ?? '') === $type->value)>{{ $type->label() }}</option>@endforeach
        </select>
        <select name="severity" class="rounded-[var(--nc-radius-sm)] border border-[var(--nc-border)] px-3 py-2 text-sm">
            <option value="">Severidade</option>
            @foreach($severities as $severity)<option value="{{ $severity->value }}" @selected(($filters['severity'] ?? '') === $severity->value)>{{ $severity->label() }}</option>@endforeach
        </select>
        <select name="visibility" class="rounded-[var(--nc-radius-sm)] border border-[var(--nc-border)] px-3 py-2 text-sm">
            <option value="">Visibilidade</option>
            @foreach($visibilities as $visibility)<option value="{{ $visibility->value }}" @selected(($filters['visibility'] ?? '') === $visibility->value)>{{ $visibility->label() }}</option>@endforeach
        </select>
        <select name="origin" class="rounded-[var(--nc-radius-sm)] border border-[var(--nc-border)] px-3 py-2 text-sm">
            <option value="">Origem</option>
            @foreach(($filterOptions['origins'] ?? []) as $origin)<option value="{{ $origin }}" @selected(($filters['origin'] ?? '') === $origin)>{{ $origin }}</option>@endforeach
        </select>
        <input type="date" name="from" value="{{ $filters['from'] ?? '' }}" class="rounded-[var(--nc-radius-sm)] border border-[var(--nc-border)] px-3 py-2 text-sm">
        <input type="date" name="to" value="{{ $filters['to'] ?? '' }}" class="rounded-[var(--nc-radius-sm)] border border-[var(--nc-border)] px-3 py-2 text-sm">
        <div class="lg:col-span-6 flex flex-wrap items-center gap-3">
            @foreach(['important' => 'Importantes', 'critical' => 'Críticos', 'pinned' => 'Fixados', 'requires_attention' => 'Atenção', 'unreviewed' => 'Não revisados', 'patient_visible' => 'Paciente vê', 'automatic' => 'Automáticos', 'manual' => 'Manuais'] as $key => $label)
                <label class="inline-flex items-center gap-2 rounded-[var(--nc-radius-sm)] border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-600">
                    <input type="checkbox" name="{{ $key }}" value="1" @checked($filters[$key] ?? false)>
                    {{ $label }}
                </label>
            @endforeach
            <x-ui.button icon="search">Filtrar</x-ui.button>
            <x-ui.button :href="route('clinical.patients.timeline.index', $patient)" variant="secondary" icon="x">Limpar</x-ui.button>
        </div>
    </form>
</x-ui.card>
