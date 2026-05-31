@props(['status'])
<span class="inline-flex rounded-full bg-slate-100 px-2 py-1 text-xs font-semibold text-slate-700">{{ $status instanceof \BackedEnum ? $status->label() : str($status)->headline() }}</span>
