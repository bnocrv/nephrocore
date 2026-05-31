@props(['task'])
<div class="rounded-lg border border-slate-200 bg-white p-4">
    <div class="flex items-start justify-between gap-3">
        <h4 class="text-sm font-semibold text-slate-950">{{ $task->title }}</h4>
        <span class="text-xs font-medium text-slate-500">{{ $task->display_status }}</span>
    </div>
    <p class="mt-2 text-sm text-slate-600">{{ $task->description }}</p>
    <p class="mt-3 text-xs text-slate-500">Prazo {{ $task->due_date?->format('d/m/Y') ?? 'não definido' }}</p>
</div>
