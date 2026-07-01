@props(['label' => null, 'name', 'hint' => null])

<div>
    @if ($label)
        <label for="{{ $name }}" class="text-sm font-semibold text-slate-700">{{ $label }}</label>
    @endif
    <select id="{{ $name }}" name="{{ $name }}"
            {{ $attributes->merge(['class' => 'nc-focus-ring mt-1.5 h-10 w-full rounded-[var(--nc-radius-sm)] border border-[var(--nc-border)] bg-white px-3 text-sm text-slate-900 shadow-[var(--nc-shadow-xs)] transition disabled:bg-slate-100 disabled:text-slate-500']) }}>
        {{ $slot }}
    </select>
    @if ($hint)
        <p class="mt-1.5 text-xs text-slate-500">{{ $hint }}</p>
    @endif
    @if (isset($errors) && $errors->has($name))
        <p class="mt-1 text-sm text-red-600">{{ $errors->first($name) }}</p>
    @endif
</div>
