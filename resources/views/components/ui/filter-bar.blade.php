@props([
    'action' => null,
    'method' => 'GET',
])

<section {{ $attributes->merge(['class' => 'nc-card p-4']) }}>
    <form method="{{ $method }}" @if ($action) action="{{ $action }}" @endif class="grid gap-3 md:grid-cols-12">
        {{ $slot }}
    </form>
</section>
