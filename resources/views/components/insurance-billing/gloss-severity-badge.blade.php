@props(['severity'])<span class="rounded bg-red-100 px-2 py-1 text-xs font-semibold">{{ $severity instanceof \BackedEnum ? $severity->label() : $severity }}</span>
