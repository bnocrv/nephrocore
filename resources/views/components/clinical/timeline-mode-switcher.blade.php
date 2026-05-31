@props(['mode' => 'detailed', 'patient'])

@php
    $modes = [
        'compact' => ['label' => 'Compacto', 'icon' => 'menu'],
        'detailed' => ['label' => 'Detalhado', 'icon' => 'file-text'],
        'care' => ['label' => 'Linha de cuidado', 'icon' => 'activity'],
    ];
@endphp

<div class="inline-flex rounded-[var(--nc-radius-sm)] border border-slate-200 bg-white p-1">
    @foreach($modes as $key => $item)
        <a href="{{ route('clinical.patients.timeline.index', array_merge([$patient], request()->except('page'), ['mode' => $key])) }}"
           class="inline-flex items-center gap-1 rounded-[var(--nc-radius-sm)] px-3 py-2 text-xs font-semibold {{ $mode === $key ? 'bg-slate-950 text-white' : 'text-slate-600 hover:bg-slate-50' }}">
            <x-ui.icon :name="$item['icon']" size="14" />
            {{ $item['label'] }}
        </a>
    @endforeach
</div>
