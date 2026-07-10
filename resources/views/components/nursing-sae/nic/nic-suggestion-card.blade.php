@props(['suggestion'])

<article {{ $attributes->class('nc-card p-4') }}>
    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
        <div class="min-w-0">
            <h3 class="font-semibold text-slate-950">{{ data_get($suggestion, 'intervention.title') }}</h3>
            <p class="mt-1 text-xs font-medium text-slate-500">{{ data_get($suggestion, 'nanda_diagnosis.code') }} · {{ data_get($suggestion, 'nanda_diagnosis.title') }}</p>
        </div>
        <x-nursing-sae.nic.nic-confidence-badge :score="data_get($suggestion, 'score', 0)" />
    </div>

    <ul class="mt-4 space-y-2 text-sm text-slate-600">
        @foreach (data_get($suggestion, 'evidence', []) as $item)
            <li class="rounded-[var(--nc-radius-sm)] bg-slate-50 px-3 py-2">{{ $item }}</li>
        @endforeach
    </ul>
</article>
