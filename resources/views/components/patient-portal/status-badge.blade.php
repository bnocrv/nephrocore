@props(['active' => false])
<span class="inline-flex rounded-[var(--nc-radius-sm)] border px-2 py-1 text-xs font-semibold {{ $active ? 'border-emerald-200 bg-emerald-50 text-emerald-700' : 'border-slate-200 bg-slate-50 text-slate-600' }}">{{ $active ? 'Ativo' : 'Inativo' }}</span>
