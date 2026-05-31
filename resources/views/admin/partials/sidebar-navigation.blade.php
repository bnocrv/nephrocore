@php
    $navigationGroups = config('navigation');
    $currentUser = auth()->user();
@endphp

@foreach ($navigationGroups as $group)
    @php
        $visibleItems = collect($group['items'])
            ->filter(fn (array $item): bool => blank($item['permission']) || (bool) $currentUser?->hasPermission($item['permission']));
    @endphp

    @if ($visibleItems->isNotEmpty())
        <section>
            <h2 class="px-2 text-xs font-semibold uppercase tracking-wide text-slate-500">{{ $group['label'] }}</h2>
            <div class="mt-2 space-y-1">
                @foreach ($visibleItems as $item)
                    <x-ui.sidebar-item :label="$item['label']" :route="$item['route']" :token="$item['token']" />
                @endforeach
            </div>
        </section>
    @endif
@endforeach
