@props(['alerts'])
@if($alerts->isNotEmpty())
    <div class="rounded-[var(--nc-radius-sm)] border border-red-200 bg-red-50 p-4">
        <div class="flex flex-wrap items-center gap-2">
            <x-ui.icon name="alert-triangle" size="18" class="text-red-700" />
            <p class="text-sm font-semibold text-red-950">Alertas clínicos ativos</p>
        </div>
        <div class="mt-3 grid gap-2 md:grid-cols-2">
            @foreach($alerts->take(6) as $alert)
                <a href="{{ $alert['href'] }}" class="rounded-[var(--nc-radius-sm)] border border-red-100 bg-white px-3 py-2 text-sm hover:border-red-300">
                    <span class="font-semibold text-slate-950">{{ $alert['title'] }}</span>
                    <span class="ml-2 text-xs font-semibold text-red-700">{{ $alert['badge'] }}</span>
                    <span class="block text-xs text-slate-500">{{ $alert['description'] }}</span>
                </a>
            @endforeach
        </div>
    </div>
@endif
