@props(['attachment', 'patient', 'examRequest'])
<div class="rounded-[var(--nc-radius-sm)] border border-slate-200 bg-white p-4">
    <div class="flex items-start justify-between gap-3">
        <div><p class="text-sm font-semibold text-slate-950">{{ $attachment->original_name }}</p><p class="mt-1 text-xs text-slate-500">{{ $attachment->display_type }} · {{ $attachment->file_size_human }} · {{ $attachment->uploaded_at?->format('d/m/Y H:i') }}</p></div>
        <x-ui.button :href="route('clinical.patients.medical-record.exams.attachments.download', [$patient, $examRequest, $attachment])" icon="download">Baixar</x-ui.button>
    </div>
    @if($attachment->description)<p class="mt-3 text-sm text-slate-600">{{ $attachment->description }}</p>@endif
</div>
