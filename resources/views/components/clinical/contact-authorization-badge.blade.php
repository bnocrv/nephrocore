@props(['allowed' => false, 'label'])
<span class="inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-xs font-semibold ring-1 {{ $allowed ? 'bg-emerald-50 text-emerald-700 ring-emerald-200' : 'bg-slate-50 text-slate-500 ring-slate-200' }}">
    <x-ui.icon :name="$allowed ? 'check-circle' : 'circle'" size="13" />
    {{ $label }}
</span>
