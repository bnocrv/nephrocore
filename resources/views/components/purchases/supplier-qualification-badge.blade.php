@props(['status'])
@php($value = $status instanceof \BackedEnum ? $status->value : (string) $status)
@php($label = $status instanceof \BackedEnum && method_exists($status, 'label') ? $status->label() : ucfirst($value))
@php($color = ['pending'=>'bg-amber-100 text-amber-800','approved'=>'bg-emerald-100 text-emerald-800','rejected'=>'bg-rose-100 text-rose-800','expired'=>'bg-orange-100 text-orange-800','suspended'=>'bg-slate-900 text-white'][$value] ?? 'bg-slate-100 text-slate-700')
<span class="rounded-full px-2 py-1 text-xs font-semibold {{ $color }}">{{ $label }}</span>
