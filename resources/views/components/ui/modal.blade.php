@props(['id', 'title' => null])

<div id="{{ $id }}" class="fixed inset-0 z-50 hidden place-items-center bg-slate-950/50 p-4 backdrop-blur-sm">
    <section {{ $attributes->merge(['class' => 'nc-card w-full max-w-lg p-6 shadow-xl']) }}>
        @if ($title)
            <h2 class="text-lg font-semibold text-slate-950">{{ $title }}</h2>
        @endif
        <div class="mt-4">{{ $slot }}</div>
    </section>
</div>
