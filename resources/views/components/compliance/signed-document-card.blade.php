@props(['document'])
<div class="rounded-[var(--nc-radius-sm)] border border-slate-200 bg-white p-4">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <p class="text-sm font-semibold text-slate-950">{{ $document->original_name }}</p>
            <p class="mt-1 text-xs text-slate-500">{{ $document->display_validation_status }} · {{ $document->file_size_human }} · {{ $document->created_at?->format('d/m/Y H:i') }}</p>
            <p class="mt-1 font-mono text-[11px] text-slate-500">{{ $document->checksum }}</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <x-ui.button :href="route('compliance.signed-documents.download', $document)" icon="download">Arquivo</x-ui.button>
            @if($document->manifest_path)<x-ui.button :href="route('compliance.signed-documents.manifest', $document)" variant="secondary" icon="file-text">Manifesto</x-ui.button>@endif
        </div>
    </div>
</div>
