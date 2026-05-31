@props(['message'])
@if(filled($message))
    <div class="rounded-[var(--nc-radius-sm)] border border-amber-200 bg-amber-50 p-3 text-sm font-semibold text-amber-800">{{ $message }}</div>
@endif
