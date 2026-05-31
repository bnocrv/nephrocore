@props(['date'])
@php($expired = $date && \Illuminate\Support\Carbon::parse($date)->isPast())
<span class="inline-flex rounded-full px-2 py-1 text-xs font-semibold {{ $expired ? 'bg-red-50 text-red-700' : 'bg-orange-50 text-orange-700' }}">{{ $date ? \Illuminate\Support\Carbon::parse($date)->format('d/m/Y') : 'Sem validade' }}</span>
