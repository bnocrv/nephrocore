@props(['status'])
@php($value = $status instanceof \BackedEnum ? $status->value : (string) $status)
@php($label = $status instanceof \BackedEnum && method_exists($status, 'label') ? $status->label() : ucfirst($value))
@php($color = ['draft'=>'bg-slate-100 text-slate-700','posted'=>'bg-emerald-100 text-emerald-800','cancelled'=>'bg-rose-100 text-rose-800'][$value] ?? 'bg-slate-100 text-slate-700')
<span class="rounded-full px-2 py-1 text-xs font-semibold {{ $color }}">{{ $label }}</span>
