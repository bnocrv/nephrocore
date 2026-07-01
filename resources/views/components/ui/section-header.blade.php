@props(['title', 'subtitle' => null, 'eyebrow' => null])

<div {{ $attributes->merge(['class' => 'flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between']) }}>
    <div>
        @if ($eyebrow)
            <p class="mb-1 text-xs font-bold uppercase tracking-[0.14em] text-blue-700">{{ $eyebrow }}</p>
        @endif
        <h2 class="text-xl font-bold text-slate-950">{{ $title }}</h2>
        @if ($subtitle)
            <p class="mt-1 max-w-3xl text-sm leading-6 text-slate-500">{{ $subtitle }}</p>
        @endif
    </div>
    @if (trim($slot) !== '')
        <div class="flex items-center gap-2">{{ $slot }}</div>
    @endif
</div>
