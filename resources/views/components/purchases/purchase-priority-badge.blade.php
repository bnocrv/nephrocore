@props(['priority'])
@php($value = $priority instanceof \BackedEnum ? $priority->value : (string) $priority)
@php($label = $priority instanceof \BackedEnum && method_exists($priority, 'label') ? $priority->label() : ucfirst($value))
@php($color = ['routine'=>'bg-slate-100 text-slate-700','priority'=>'bg-blue-100 text-blue-800','urgent'=>'bg-orange-100 text-orange-800','emergency'=>'bg-rose-100 text-rose-800'][$value] ?? 'bg-slate-100 text-slate-700')
<span class="rounded-full px-2 py-1 text-xs font-semibold {{ $color }}">{{ $label }}</span>
