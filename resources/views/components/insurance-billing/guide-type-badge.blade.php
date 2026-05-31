@props(['type'])<span class="rounded bg-emerald-100 px-2 py-1 text-xs font-semibold">{{ $type instanceof \BackedEnum ? $type->label() : $type }}</span>
