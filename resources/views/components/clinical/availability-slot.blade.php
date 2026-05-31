@props(['slot'])
<span class="inline-flex rounded border px-2 py-1 text-xs {{ $slot['available'] ? 'border-emerald-200 bg-emerald-50 text-emerald-700' : 'border-slate-200 bg-slate-50 text-slate-500' }}">{{ $slot['starts_at']->format('H:i') }}</span>
