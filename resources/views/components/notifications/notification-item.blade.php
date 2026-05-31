@props(['notification'])

@php
    $data = $notification->data;
    $unread = is_null($notification->read_at);
@endphp

<article class="rounded-[var(--nc-radius-md)] border {{ $unread ? 'border-teal-200 bg-teal-50/40' : 'border-slate-200 bg-white' }} p-4">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
        <a href="{{ route('notifications.show', $notification) }}" class="min-w-0 flex-1">
            <div class="flex flex-wrap items-center gap-2">
                @if ($unread)
                    <span class="size-2 rounded-full bg-teal-600"></span>
                @endif
                <h3 class="text-sm font-bold text-slate-950">{{ $data['title'] ?? 'Notificação' }}</h3>
                <x-notifications.notification-category-badge :category="$data['category'] ?? 'system'" />
                <x-notifications.notification-severity-badge :severity="$data['severity'] ?? 'info'" />
            </div>
            <p class="mt-2 line-clamp-2 text-sm leading-6 text-slate-600">{{ $data['message'] ?? '' }}</p>
            <p class="mt-2 text-xs font-medium text-slate-400">{{ $notification->created_at?->format('d/m/Y H:i') }}</p>
        </a>
        @if ($unread)
            <form method="POST" action="{{ route('notifications.read', $notification->id) }}">
                @csrf
                @method('PATCH')
                <button type="submit" class="rounded-[var(--nc-radius-sm)] border border-slate-200 bg-white px-3 py-2 text-xs font-bold text-slate-700 hover:bg-slate-50">Marcar lida</button>
            </form>
        @endif
    </div>
</article>
