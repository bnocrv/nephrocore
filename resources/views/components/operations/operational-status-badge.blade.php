@props(['status'])

<div class="inline-flex items-center gap-2 rounded-full border border-{{ $status['tone'] ?? 'slate' }}-200 bg-{{ $status['tone'] ?? 'slate' }}-50 px-3 py-1.5 text-sm font-semibold text-{{ $status['tone'] ?? 'slate' }}-800" data-unit-status>
    <span class="size-2 rounded-full bg-{{ $status['tone'] ?? 'slate' }}-500"></span>
    <span>{{ $status['label'] ?? 'Status' }}</span>
</div>
