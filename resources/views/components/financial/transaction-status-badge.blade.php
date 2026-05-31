@props(['status'])
@php($value=$status instanceof \BackedEnum?$status->value:$status)
@php($label=$status instanceof \BackedEnum&&method_exists($status,'label')?$status->label():str($value)->headline())
<span {{ $attributes->class(['inline-flex items-center rounded px-2 py-0.5 text-xs font-semibold','bg-emerald-50 text-emerald-700'=>$value==='paid','bg-amber-50 text-amber-700'=>in_array($value,['pending','partially_paid','overdue']),'bg-red-50 text-red-700'=>$value==='cancelled']) }}>{{ $label }}</span>
