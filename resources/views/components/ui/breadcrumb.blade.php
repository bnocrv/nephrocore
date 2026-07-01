@props([
    'items' => [],
])

<nav aria-label="Breadcrumb" class="text-sm">
    <ol class="flex flex-wrap items-center gap-2 text-slate-500">
        <li><a href="{{ route('admin.dashboard') }}" class="font-medium text-slate-600 hover:text-blue-700">Dashboard</a></li>
        @foreach ($items as $item)
            <li class="text-slate-300">/</li>
            <li>
                @if (($item['url'] ?? null) && ! $loop->last)
                    <a href="{{ $item['url'] }}" class="font-medium text-slate-600 hover:text-blue-700">{{ $item['label'] }}</a>
                @else
                    <span class="font-medium text-slate-900">{{ $item['label'] }}</span>
                @endif
            </li>
        @endforeach
    </ol>
</nav>
