@props(['label' => null, 'name', 'type' => 'text', 'value' => null, 'hint' => null])

<div>
    @if ($label)
        <label for="{{ $name }}" class="text-sm font-semibold text-slate-700">{{ $label }}</label>
    @endif
    <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" value="{{ old($name, $value) }}"
           {{ $attributes->merge(['class' => 'nc-focus-ring mt-1.5 h-10 w-full rounded-[var(--nc-radius-sm)] border border-[var(--nc-border)] bg-white px-3 text-sm text-slate-900 shadow-[var(--nc-shadow-xs)] transition placeholder:text-slate-400 disabled:bg-slate-100 disabled:text-slate-500']) }}>
    @if ($hint)
        <p class="mt-1.5 text-xs text-slate-500">{{ $hint }}</p>
    @endif
    @if (isset($errors) && $errors->has($name))
        <p class="mt-1 text-sm text-red-600">{{ $errors->first($name) }}</p>
    @endif
</div>
