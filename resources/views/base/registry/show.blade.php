<x-layouts.admin :title="$title">
    <x-slot:actions>
        <x-ui.button variant="secondary" :href="route($routeName.'.index')">Voltar</x-ui.button>
        <x-ui.button :href="route($routeName.'.edit', $record)">Editar</x-ui.button>
    </x-slot:actions>

    <x-ui.card :title="$title" subtitle="Detalhes do cadastro selecionado.">
        <dl class="grid gap-4 md:grid-cols-2">
            @foreach ($fields as $field)
                @php
                    $value = data_get($record, $field['name']);
                    if (($field['type'] ?? null) === 'select') {
                        $value = ($options[$field['options']] ?? [])[$value] ?? $value;
                    }
                @endphp
                <div class="rounded-md border border-slate-200 bg-slate-50 p-4">
                    <dt class="text-xs font-semibold uppercase text-slate-500">{{ $field['label'] }}</dt>
                    <dd class="mt-1 text-sm font-medium text-slate-950">
                        @if ($value instanceof \Illuminate\Support\Carbon)
                            {{ $value->format('d/m/Y') }}
                        @else
                            {{ filled($value) ? $value : '-' }}
                        @endif
                    </dd>
                </div>
            @endforeach
            <div class="rounded-md border border-slate-200 bg-slate-50 p-4">
                <dt class="text-xs font-semibold uppercase text-slate-500">Status</dt>
                <dd class="mt-1">
                    @if ($record->is_active)
                        <x-ui.badge-status status="active">Ativo</x-ui.badge-status>
                    @else
                        <x-ui.badge-status status="inactive">Inativo</x-ui.badge-status>
                    @endif
                </dd>
            </div>
        </dl>
    </x-ui.card>
</x-layouts.admin>
