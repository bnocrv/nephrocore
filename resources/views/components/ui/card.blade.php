@props([
    'title' => null,
    'subtitle' => null,
    'padding' => 'p-5',
])

<section {{ $attributes->merge(['class' => "nc-card {$padding}"]) }}>
    @if ($title || $subtitle)
        <header class="mb-4 border-b border-slate-100 pb-3">
            @if ($title)
                <h2 class="text-sm font-bold tracking-normal text-[var(--nc-text-strong)]">{{ $title }}</h2>
            @endif
            @if ($subtitle)
                <p class="mt-1 text-sm leading-6 text-slate-500">{{ $subtitle }}</p>
            @endif
        </header>
    @endif

    {{ $slot }}
</section>
