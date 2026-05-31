@props(['title','value','tone'=>'amber'])
<div {{ $attributes->class('rounded border border-slate-200 bg-white p-4') }}><div class="text-sm text-slate-600">{{ $title }}</div><div class="mt-2 text-xl font-semibold">{{ $value }}</div></div>
