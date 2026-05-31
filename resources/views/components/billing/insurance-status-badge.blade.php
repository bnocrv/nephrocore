@props(['active' => true, 'status' => null])
@php($label = $status ? ['active'=>'Ativo','inactive'=>'Inativo','expired'=>'Expirado','pending_authorization'=>'Autorização pendente'][$status] ?? $status : ($active ? 'Ativo' : 'Inativo'))
@php($ok = $status ? $status === 'active' : $active)
<span {{ $attributes->merge(['class' => 'inline-flex rounded-full px-2.5 py-1 text-xs font-bold ring-1 '.($ok ? 'bg-emerald-50 text-emerald-700 ring-emerald-100' : 'bg-slate-100 text-slate-700 ring-slate-200')]) }}>{{ $label }}</span>
