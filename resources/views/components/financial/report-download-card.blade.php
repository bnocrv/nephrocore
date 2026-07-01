@props(['run'])

<article class="nc-card p-4">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="min-w-0">
            <p class="font-semibold text-slate-950">{{ $run->title }}</p>
            <p class="mt-1 text-xs text-slate-500">{{ $run->generated_at?->format('d/m/Y H:i') }}</p>
        </div>

        @if ($run->file_path)
            <x-ui.button :href="route('financial.reports.runs.download', $run)" size="sm" icon="download">Baixar</x-ui.button>
        @endif
    </div>
</article>
