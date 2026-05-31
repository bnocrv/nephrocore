@props(['event', 'patient'])
<article class="relative rounded-[var(--nc-radius-sm)] border border-[var(--nc-border)] bg-white p-4 shadow-sm">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                @if($event->is_pinned)<span class="rounded-full bg-slate-950 px-2 py-1 text-[11px] font-semibold text-white">Fixado</span>@endif
                @if($event->is_important)<span class="rounded-full bg-amber-50 px-2 py-1 text-[11px] font-semibold text-amber-700">Importante</span>@endif
                <x-clinical.timeline-severity-badge :severity="$event->severity" />
                <x-clinical.timeline-category-badge :category="$event->category" />
            </div>
            <h3 class="mt-3 text-sm font-semibold text-slate-950">{{ $event->title }}</h3>
            <p class="mt-1 text-xs text-slate-500">{{ $event->typeLabel() }} · {{ $event->formatted_occurred_at }} · {{ $event->createdBy?->full_name ?? 'Sistema' }}</p>
        </div>
        <x-ui.button size="sm" variant="secondary" :href="route('clinical.patients.timeline.show', [$patient, $event])">Abrir</x-ui.button>
    </div>
    @if($event->summary)<p class="mt-3 text-sm leading-6 text-slate-600">{{ $event->summary }}</p>@endif
</article>
