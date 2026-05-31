@props(['label' => null, 'name', 'hint' => null])

<div>
    @if ($label)
        <label for="{{ $name }}" class="text-sm font-semibold text-slate-700">{{ $label }}</label>
    @endif
    <textarea id="{{ $name }}" name="{{ $name }}" {{ $attributes->merge(['class' => 'nc-focus-ring mt-1.5 min-h-28 w-full rounded-[var(--nc-radius-sm)] border border-[var(--nc-border)] bg-white px-3 py-2 text-sm text-slate-900 shadow-xs transition placeholder:text-slate-400']) }}>{{ $slot }}</textarea>
    @if ($hint)
        <p class="mt-1.5 text-xs text-slate-500">{{ $hint }}</p>
    @endif
    @if (isset($errors) && $errors->has($name))
        <p class="mt-1 text-sm text-red-600">{{ $errors->first($name) }}</p>
    @endif
</div>
