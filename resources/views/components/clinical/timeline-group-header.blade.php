@props(['date'])
<div class="sticky top-0 z-10 -mx-2 mb-3 bg-[var(--nc-bg)] px-2 py-2">
    <span class="rounded-full bg-white px-3 py-1 text-xs font-semibold text-slate-600 ring-1 ring-[var(--nc-border)]">{{ \Illuminate\Support\Carbon::parse($date)->translatedFormat('d \\d\\e F \\d\\e Y') }}</span>
</div>
