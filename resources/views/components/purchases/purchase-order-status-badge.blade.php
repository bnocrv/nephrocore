@props(['status'])
@php($value = $status instanceof \BackedEnum ? $status->value : (string) $status)
@php($label = $status instanceof \BackedEnum && method_exists($status, 'label') ? $status->label() : ucfirst(str_replace('_',' ', $value)))
@php($color = ['draft'=>'bg-slate-100 text-slate-700','pending_approval'=>'bg-amber-100 text-amber-800','approved'=>'bg-blue-100 text-blue-800','partially_received'=>'bg-indigo-100 text-indigo-800','received'=>'bg-emerald-100 text-emerald-800','cancelled'=>'bg-rose-100 text-rose-800','closed'=>'bg-slate-200 text-slate-800'][$value] ?? 'bg-slate-100 text-slate-700')
<span class="rounded-full px-2 py-1 text-xs font-semibold {{ $color }}">{{ $label }}</span>
