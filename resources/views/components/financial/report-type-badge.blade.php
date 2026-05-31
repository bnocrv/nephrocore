@props(['type'])<span class="rounded-full bg-indigo-50 px-2 py-1 text-xs font-semibold text-indigo-700">{{ $type instanceof \BackedEnum ? $type->label() : $type }}</span>
