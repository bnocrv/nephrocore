@props(['type'])
<span class="inline-flex rounded-full bg-slate-950 px-2 py-1 text-xs font-semibold text-white">{{ $type instanceof \BackedEnum ? $type->label() : str($type)->headline() }}</span>
