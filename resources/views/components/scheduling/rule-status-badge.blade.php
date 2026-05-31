@props(['active' => false])
<span class="inline-flex rounded-full px-2 py-1 text-xs font-semibold {{ $active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">{{ $active ? 'Ativa' : 'Inativa' }}</span>
