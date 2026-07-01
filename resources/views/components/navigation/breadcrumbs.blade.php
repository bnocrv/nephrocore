@props(['items' => []])

<nav {{ $attributes->merge(['class' => 'flex items-center gap-2 text-sm text-slate-500']) }} aria-label="Breadcrumb">
    <a href="{{ route('home') }}" class="font-medium text-slate-600 hover:text-cyan-800">NephroCore</a>
    @foreach ($items as $item)
        <span class="text-slate-300">/</span>
        <span class="{{ $loop->last ? 'font-semibold text-slate-900' : '' }}">{{ $item['label'] ?? $item }}</span>
    @endforeach
</nav>
