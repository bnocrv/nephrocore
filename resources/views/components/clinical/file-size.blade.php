@props(['bytes' => 0])
@php($size = $bytes >= 1048576 ? number_format($bytes / 1048576, 2, ',', '.').' MB' : number_format(max(1, $bytes) / 1024, 1, ',', '.').' KB')
<span {{ $attributes->merge(['class' => 'text-xs font-semibold text-slate-500']) }}>{{ $size }}</span>
