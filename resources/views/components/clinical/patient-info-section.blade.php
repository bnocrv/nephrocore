@props(['title', 'items' => []])

<x-ui.card :title="$title">
    <dl class="grid gap-4 sm:grid-cols-2">
        @foreach ($items as $label => $value)
            <div>
                <dt class="text-xs font-bold uppercase tracking-wide text-slate-500">{{ $label }}</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-900">{{ filled($value) ? $value : 'Não informado' }}</dd>
            </div>
        @endforeach
    </dl>
</x-ui.card>
