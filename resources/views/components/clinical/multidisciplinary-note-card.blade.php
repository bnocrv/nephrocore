@props(['note', 'patient'])
<a href="{{ route('clinical.patients.medical-record.multidisciplinary-notes.show', [$patient, $note]) }}" class="block rounded-[var(--nc-radius-sm)] border border-slate-200 bg-white p-4 nc-transition hover:border-cyan-300 hover:shadow-sm">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <p class="text-sm font-semibold text-slate-950">{{ $note->title ?: 'Evolução multidisciplinar' }}</p>
            <p class="mt-1 text-xs text-slate-500">{{ $note->note_number }} · {{ $note->created_at?->format('d/m/Y H:i') }} · {{ $note->createdBy?->full_name ?? 'Autor não informado' }}</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <x-clinical.multidisciplinary-discipline-badge :discipline="$note->discipline" />
            <x-clinical.soap-note-status-badge :status="$note->status" />
        </div>
    </div>
    <p class="mt-3 text-sm text-slate-600">{{ $note->summary ?: 'Rascunho sem resumo assistencial estruturado.' }}</p>
    <div class="mt-3 flex flex-wrap gap-2">
        <x-ui.badge variant="{{ $note->confidentiality_level === 'confidential' ? 'danger' : ($note->confidentiality_level === 'restricted' ? 'warning' : 'neutral') }}">{{ $note->display_confidentiality }}</x-ui.badge>
        @if($note->is_important)<x-ui.badge variant="danger" dot>Importante</x-ui.badge>@endif
        <x-clinical.multidisciplinary-follow-up-badge :note="$note" />
    </div>
</a>
