@props(['run'])
<div class="space-y-1">
    <div class="flex items-center justify-between text-xs font-semibold text-slate-500"><span>Progresso</span><span>{{ $run->progress_percent }}%</span></div>
    <div class="h-2 overflow-hidden rounded bg-slate-100"><div class="h-full bg-emerald-500" style="width: {{ $run->progress_percent }}%"></div></div>
</div>
