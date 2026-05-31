@props(['status'])<span class="rounded bg-slate-100 px-2 py-1 text-xs font-semibold">{{ $status instanceof \BackedEnum ? $status->label() : $status }}</span>
