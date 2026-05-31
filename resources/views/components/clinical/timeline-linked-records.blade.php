@props(['links' => []])

@if(count($links))
    <div class="flex flex-wrap gap-2">
        @foreach($links as $link)
            <a href="{{ $link['href'] }}" class="nc-focus-ring inline-flex items-center gap-1 rounded-[var(--nc-radius-sm)] border border-slate-200 bg-slate-50 px-2.5 py-1.5 text-xs font-semibold text-slate-700 hover:border-slate-300 hover:bg-white">
                <x-ui.icon :name="$link['icon']" size="14" />
                {{ $link['label'] }}
            </a>
        @endforeach
    </div>
@endif
