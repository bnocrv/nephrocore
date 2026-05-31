@props(['insights'])

<aside class="space-y-4">
    <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-1">
        @foreach($insights['cards'] as $card)
            <div class="rounded-[var(--nc-radius-sm)] border border-slate-200 bg-white p-4">
                <div class="flex items-center justify-between gap-3">
                    <p class="text-xs font-semibold uppercase text-slate-500">{{ $card['label'] }}</p>
                    <x-ui.icon :name="$card['icon']" size="16" class="text-slate-500" />
                </div>
                <p class="mt-2 text-2xl font-semibold text-slate-950">{{ $card['value'] }}</p>
            </div>
        @endforeach
    </div>

    <x-ui.card title="Marcos importantes" padding="p-4">
        <div class="space-y-3">
            @forelse($insights['milestones'] as $event)
                <a href="{{ route('clinical.patients.timeline.show', [$event->patient_id, $event]) }}" class="block rounded-[var(--nc-radius-sm)] border border-slate-200 p-3 hover:bg-slate-50">
                    <p class="text-sm font-semibold text-slate-900">{{ $event->title }}</p>
                    <p class="mt-1 text-xs text-slate-500">{{ $event->formatted_occurred_at }} · {{ $event->human_severity }}</p>
                </a>
            @empty
                <p class="text-sm text-slate-500">Nenhum marco destacado.</p>
            @endforelse
        </div>
    </x-ui.card>

    <x-ui.card title="Módulos vinculados" padding="p-4">
        <div class="space-y-2">
            @foreach($insights['module_counts'] as $item)
                <div class="flex items-center justify-between gap-3 text-sm">
                    <span class="text-slate-600">{{ $item['label'] }}</span>
                    <strong class="text-slate-950">{{ $item['value'] }}</strong>
                </div>
            @endforeach
        </div>
    </x-ui.card>
</aside>
