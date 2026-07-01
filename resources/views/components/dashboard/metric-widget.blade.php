@props(['title', 'value', 'description' => null, 'tone' => 'primary', 'icon' => 'activity'])
<article {{ $attributes->merge(['class' => 'nc-card p-4']) }}>
    <div class="flex items-start justify-between gap-3">
        <div class="min-w-0">
            <p class="text-xs font-bold uppercase tracking-wide text-slate-500">{{ $title }}</p>
            <p class="mt-2 text-2xl font-bold text-slate-950">{{ $value }}</p>
            @if($description)
                <p class="mt-1 text-xs leading-5 text-slate-500">{{ $description }}</p>
            @endif
        </div>
        <span class="rounded-[var(--nc-radius-sm)] bg-blue-50 p-2 text-blue-700">
            <x-ui.icon :name="$icon" size="18"/>
        </span>
    </div>
</article>
