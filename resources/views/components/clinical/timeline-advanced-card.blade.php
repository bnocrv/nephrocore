@props(['card', 'patient'])

@php
    $event = $card['event'];
    $mode = $card['mode'];
    $tone = [
        'red' => 'border-red-200 bg-red-50/40',
        'amber' => 'border-amber-200 bg-amber-50/40',
        'emerald' => 'border-emerald-200 bg-emerald-50/30',
        'blue' => 'border-blue-200 bg-blue-50/30',
        'slate' => 'border-slate-200 bg-slate-50/40',
        'primary' => 'border-[var(--nc-border)] bg-white',
    ][$card['color']] ?? 'border-[var(--nc-border)] bg-white';
@endphp

<article class="rounded-[var(--nc-radius)] border {{ $tone }} p-4 shadow-sm">
    <div class="flex flex-col gap-3 md:flex-row md:items-start md:justify-between">
        <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex size-9 items-center justify-center rounded-[var(--nc-radius-sm)] bg-white text-slate-700 ring-1 ring-slate-200"><x-ui.icon :name="$card['icon']" size="17" /></span>
                <h3 class="text-sm font-semibold text-slate-950">{{ $event->title }}</h3>
                <x-clinical.timeline-severity-badge :severity="$event->severity" />
                <x-clinical.timeline-category-badge :category="$event->category" />
            </div>
            <div class="mt-2 flex flex-wrap items-center gap-2">
                <x-clinical.timeline-source-badge :source="$card['source']" />
                <x-clinical.timeline-review-status :event="$event" />
                <x-clinical.timeline-attention-badge :event="$event" />
                @if($card['status']['patient_visible'])
                    <span class="inline-flex items-center gap-1 rounded-[var(--nc-radius-sm)] bg-blue-50 px-2 py-1 text-xs font-semibold text-blue-700 ring-1 ring-blue-200"><x-ui.icon name="globe-2" size="14" />Paciente vê</span>
                @endif
            </div>
        </div>
        <p class="text-xs font-semibold text-slate-500">{{ $event->formatted_occurred_at }}</p>
    </div>

    @if($mode !== 'compact')
        <div class="mt-4 space-y-3">
            @if($event->summary || $event->description)
                <p class="text-sm leading-6 text-slate-700">{{ $event->summary ?: $event->description }}</p>
            @endif
            @if($mode === 'detailed' && filled($event->metadata))
                <dl class="grid gap-2 rounded-[var(--nc-radius-sm)] bg-white/[.07]0 p-3 text-xs sm:grid-cols-2">
                    @foreach(collect($event->metadata)->take(6) as $key => $value)
                        <div><dt class="font-semibold text-slate-500">{{ str($key)->replace('_', ' ')->headline() }}</dt><dd class="mt-1 text-slate-700">{{ is_scalar($value) ? $value : json_encode($value) }}</dd></div>
                    @endforeach
                </dl>
            @endif
            <x-clinical.timeline-linked-records :links="$card['links']" />
        </div>
    @endif

    <div class="mt-4 flex flex-wrap items-center gap-2">
        @if($card['actions']['show'])
            <x-ui.button size="sm" variant="secondary" :href="$card['actions']['show']">Abrir</x-ui.button>
        @endif
        @if($card['actions']['review'] && ! $event->reviewed_at)
            <form method="POST" action="{{ $card['actions']['review'] }}">@csrf @method('PATCH')<x-ui.button size="sm" variant="secondary" icon="check-circle">Revisar</x-ui.button></form>
        @endif
        @if($card['actions']['require_attention'])
            <form method="POST" action="{{ $card['actions']['require_attention'] }}" class="inline-flex gap-2">@csrf @method('PATCH')
                <input type="hidden" name="attention_reason" value="Revisão clínica solicitada pela timeline">
                <x-ui.button size="sm" variant="secondary" icon="bell">Atenção</x-ui.button>
            </form>
        @endif
        @if($card['actions']['clear_attention'] && $event->requires_attention)
            <form method="POST" action="{{ $card['actions']['clear_attention'] }}">@csrf @method('PATCH')<x-ui.button size="sm" variant="secondary" icon="check">Limpar atenção</x-ui.button></form>
        @endif
        @if($card['actions']['make_patient_visible'] && ! $card['status']['patient_visible'])
            <form method="POST" action="{{ $card['actions']['make_patient_visible'] }}">@csrf @method('PATCH')<x-ui.button size="sm" variant="secondary" icon="globe-2">Liberar portal</x-ui.button></form>
        @endif
        @if($card['actions']['hide_from_patient'] && $card['status']['patient_visible'])
            <form method="POST" action="{{ $card['actions']['hide_from_patient'] }}">@csrf @method('PATCH')<x-ui.button size="sm" variant="secondary" icon="lock">Ocultar portal</x-ui.button></form>
        @endif
    </div>
</article>
