@props([
    'label',
    'route',
    'token' => null,
])

@php
    $active = request()->routeIs($route) || request()->routeIs(\Illuminate\Support\Str::beforeLast($route, '.').'.*');
@endphp

<a href="{{ route($route) }}"
   {{ $attributes->merge(['class' => 'flex items-center gap-3 rounded-md px-3 py-2.5 text-sm font-medium transition '.($active ? 'bg-blue-600 text-white shadow-sm shadow-blue-950/20' : 'text-slate-300 hover:bg-slate-900 hover:text-white')]) }}>
    <span class="grid h-7 w-7 shrink-0 place-items-center rounded-md text-[11px] font-bold {{ $active ? 'bg-white/15 text-white' : 'bg-slate-900 text-slate-400' }}">
        {{ $token ?? strtoupper(substr($label, 0, 2)) }}
    </span>
    <span class="truncate">{{ $label }}</span>
</a>
