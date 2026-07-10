@props(['title'])

<article class="nc-card p-4">
    <h3 class="font-semibold text-slate-950">{{ $title }}</h3>
    <div class="mt-4 flex h-24 items-end gap-2 rounded-[var(--nc-radius-sm)] bg-slate-50 p-3">
        @foreach ([35, 62, 48, 76, 55, 88] as $bar)
            <span class="flex-1 rounded-t bg-[var(--nc-primary)]" style="height:{{ $bar }}%"></span>
        @endforeach
    </div>
</article>
