@props(['rate' => null, 'postWeight' => null])
@php($unsafe = $rate && $postWeight && ((float) $rate / (float) $postWeight) > 13)
<span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold {{ $unsafe ? 'bg-red-50 text-red-700 ring-1 ring-red-200' : 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200' }}">
    {{ $rate ? number_format((float) $rate, 1, ',', '.') . ' ml/h' : 'UF rate pendente' }}
</span>
