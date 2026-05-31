@props([
    'title' => null,
    'subtitle' => null,
    'padding' => 'p-5',
])

<section {{ $attributes->merge(['class' => "nc-card {$padding}"]) }}>
    @if ($title || $subtitle)
        <header class="mb-4">
            @if ($title)
                <h2 class="text-base font-semibold text-slate-950">{{ $title }}</h2>
            @endif
            @if ($subtitle)
                <p class="mt-1 text-sm leading-6 text-slate-500">{{ $subtitle }}</p>
            @endif
        </header>
    @endif

    {{ $slot }}
</section>
