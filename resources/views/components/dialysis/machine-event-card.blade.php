@props(['event'])
@php($variant = match((string) $event->severity) {'critical' => 'danger', 'warning' => 'warning', default => 'neutral'})
<article class="rounded-[var(--nc-radius-sm)] border border-slate-200 bg-white p-4">
    <div class="flex flex-wrap items-start justify-between gap-2">
        <div>
            <p class="text-sm font-semibold text-slate-950">{{ $event->title }}</p>
            <p class="mt-1 text-xs text-slate-500">{{ $event->display_type }} · {{ $event->occurred_at?->format('d/m/Y H:i') }}</p>
        </div>
        <x-ui.badge :variant="$variant">{{ $event->display_severity }}</x-ui.badge>
    </div>
    @if($event->description)<p class="mt-3 text-sm text-slate-600">{{ $event->description }}</p>@endif
    <p class="mt-3 text-xs font-semibold text-slate-500">{{ $event->display_status }}</p>
</article>
