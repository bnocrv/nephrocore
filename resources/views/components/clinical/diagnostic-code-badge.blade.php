@props(['system' => null, 'code' => null])
<span {{ $attributes->merge(['class' => 'inline-flex items-center rounded-full bg-slate-950 px-2.5 py-1 text-xs font-semibold text-white']) }}>{{ $code ? strtoupper((string) $system).' '.$code : 'Sem código' }}</span>
