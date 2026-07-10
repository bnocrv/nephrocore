@props(['activities' => collect()])

<ul {{ $attributes->class('space-y-2') }}>
    @foreach ($activities as $activity)
        <li class="rounded-[var(--nc-radius-sm)] border border-slate-200 bg-white px-3 py-2 text-sm">
            <div class="font-medium text-slate-900">{{ $activity->description ?? $activity['description'] }}</div>
            <div class="mt-1 flex flex-wrap gap-2 text-xs text-slate-500">
                <span>{{ $activity->activity_type ?? $activity['activity_type'] }}</span>
                <span>{{ $activity->default_frequency ?? $activity['default_frequency'] ?? '' }}</span>
                <span>{{ $activity->default_shift ?? $activity['default_shift'] ?? '' }}</span>
            </div>
        </li>
    @endforeach
</ul>
