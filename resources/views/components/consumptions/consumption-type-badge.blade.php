@props(['type'])
@php($value = $type instanceof \BackedEnum ? $type->value : $type)
@php($label = $type instanceof \BackedEnum && method_exists($type, 'label') ? $type->label() : str($value)->headline())
<span {{ $attributes->class('inline-flex items-center rounded bg-blue-50 px-2 py-0.5 text-xs font-semibold text-blue-700') }}>{{ $label }}</span>
