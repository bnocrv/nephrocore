@props(['value'=>0])<span class="{{ $value>=0?'text-emerald-700':'text-red-700' }} text-xs font-semibold">{{ $value>=0?'↑':'↓' }} {{ number_format(abs($value),2,',','.') }}%</span>
