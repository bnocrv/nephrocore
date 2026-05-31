@props(['status'])
@php($map = ['operational' => 'bg-emerald-50 text-emerald-700 ring-emerald-200', 'maintenance' => 'bg-amber-50 text-amber-700 ring-amber-200', 'inactive' => 'bg-slate-100 text-slate-600 ring-slate-200', 'restricted' => 'bg-red-50 text-red-700 ring-red-200'])
<span class="inline-flex items-center rounded-[var(--nc-radius-sm)] px-2 py-1 text-xs font-semibold ring-1 {{ $map[$status] ?? $map['inactive'] }}">{{ \App\Modules\Dialysis\Enums\DialysisRoomStatus::tryFrom($status)?->label() ?? $status }}</span>
