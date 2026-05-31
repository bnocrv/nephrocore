@props(['note'])
<div class="space-y-3">
    @if($note->correctionOf)
        <div class="rounded-[var(--nc-radius-sm)] border border-amber-200 bg-amber-50 p-3 text-sm text-amber-800">
            Correção vinculada à nota {{ $note->correctionOf->note_number }}. Justificativa: {{ $note->correction_reason }}
        </div>
    @endif
    @forelse($note->corrections as $correction)
        <a href="{{ route('clinical.patients.medical-record.multidisciplinary-notes.show', [$note->patient_id, $correction]) }}" class="block rounded-[var(--nc-radius-sm)] border border-slate-200 p-3 text-sm">
            <span class="font-semibold text-slate-950">{{ $correction->note_number }}</span>
            <span class="block text-slate-500">{{ $correction->corrected_at?->format('d/m/Y H:i') }} · {{ $correction->finalizedBy?->full_name }}</span>
            <span class="mt-1 block text-slate-600">{{ $correction->correction_reason }}</span>
        </a>
    @empty
        <p class="text-sm text-slate-500">Sem correções vinculadas.</p>
    @endforelse
</div>
