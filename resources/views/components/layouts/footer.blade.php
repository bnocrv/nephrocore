@props([
    'variant' => 'light',
])

@php
    $classes = $variant === 'dark'
        ? 'text-slate-400'
        : 'text-slate-500';
@endphp

<footer {{ $attributes->merge(['class' => "border-t border-[var(--nc-border)] bg-white/[.07]0 px-4 py-5 text-center text-xs font-medium {$classes}"]) }}>
    <span>NephroCore © 2026 · Criado e desenvolvido por Bruno Carvalho · Gestão clínica, operacional e financeira para nefrologia.</span>
</footer>
