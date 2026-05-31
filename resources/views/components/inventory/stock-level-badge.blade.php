@props(['balance' => 0, 'minimum' => null])
@php($low = $minimum !== null && (float) $balance <= (float) $minimum)
<span class="inline-flex rounded-full px-2 py-1 text-xs font-semibold {{ $low ? 'bg-amber-50 text-amber-800' : 'bg-emerald-50 text-emerald-700' }}">{{ $low ? 'Estoque baixo' : 'Saldo OK' }}</span>
