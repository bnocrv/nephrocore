@props(['updatedAt' => null])

<div class="inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-600" data-live-indicator>
    <span class="size-2 rounded-full bg-emerald-500" data-live-dot></span>
    <span data-last-updated>{{ $updatedAt ? \Illuminate\Support\Carbon::parse($updatedAt)->format('H:i:s') : now()->format('H:i:s') }}</span>
</div>
