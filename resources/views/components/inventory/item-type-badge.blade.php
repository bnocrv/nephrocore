@props(['type'])
<span class="inline-flex rounded-full bg-blue-50 px-2 py-1 text-xs font-semibold text-blue-700">{{ $type instanceof \BackedEnum ? $type->label() : str($type)->headline() }}</span>
