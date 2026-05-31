@props(['document'])
<a href="{{ route('patient-portal.documents.show', $document) }}" class="block rounded-[var(--nc-radius-sm)] border border-slate-200 bg-white p-4 hover:border-slate-300">
    <p class="font-semibold text-slate-950">{{ $document->title }}</p>
    <p class="mt-1 text-sm text-slate-500">{{ $document->category?->name ?? $document->typeLabel() }} · {{ $document->statusLabel() }}</p>
    @if($document->expires_at)<p class="mt-2 text-xs text-slate-500">Validade: {{ $document->expires_at->format('d/m/Y') }}</p>@endif
</a>
