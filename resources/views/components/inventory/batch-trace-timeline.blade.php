@props(['events'])
<ol class="space-y-3">
    @forelse($events as $event)
        <li class="border-l-2 border-slate-200 pl-4">
            <div class="flex flex-wrap items-center gap-2 text-sm">
                <span class="font-semibold text-slate-900">{{ $event->event_type?->label() ?? $event->event_type }}</span>
                <span class="text-slate-500">{{ optional($event->occurred_at)->format('d/m/Y H:i') }}</span>
                @if($event->quantity)<span class="rounded bg-slate-100 px-2 py-0.5 text-xs">{{ $event->quantity }}</span>@endif
            </div>
            <p class="mt-1 text-sm text-slate-600">{{ $event->description }}</p>
            @if($event->patient)<p class="mt-1 text-xs text-slate-500">Paciente: {{ $event->patient->full_name }}</p>@endif
        </li>
    @empty
        <li class="text-sm text-slate-500">Nenhum evento rastreável registrado.</li>
    @endforelse
</ol>
