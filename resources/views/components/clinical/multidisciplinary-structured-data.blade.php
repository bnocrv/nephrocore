@props(['note', 'summaryService'])
<div class="grid gap-3">
    @forelse(($note->structured_data ?? []) as $key => $value)
        @if(filled($value))
            <div class="rounded-[var(--nc-radius-sm)] border border-slate-200 bg-white p-3">
                <p class="text-xs font-semibold uppercase text-slate-500">{{ $summaryService->fieldLabel($note->discipline, $key) }}</p>
                <p class="mt-1 whitespace-pre-line text-sm leading-6 text-slate-700">{{ $value }}</p>
            </div>
        @endif
    @empty
        <p class="text-sm text-slate-500">Sem campos estruturados preenchidos.</p>
    @endforelse
</div>
