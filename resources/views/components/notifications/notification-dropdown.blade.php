@props(['notifications' => collect(), 'count' => 0])

<div class="relative" data-dropdown>
    <button type="button" class="nc-transition relative flex size-10 items-center justify-center rounded-[var(--nc-radius-sm)] border border-[var(--nc-border)] bg-white text-slate-600 hover:bg-slate-50" data-dropdown-trigger aria-expanded="false" aria-label="Notificações">
        <x-ui.icon name="bell" size="18" />
        <x-notifications.notification-badge :count="$count" />
    </button>
    <div hidden data-dropdown-panel class="absolute right-0 mt-2 w-[360px] max-w-[calc(100vw-2rem)] rounded-[var(--nc-radius-md)] border border-[var(--nc-border)] bg-white p-2 shadow-xl">
        <div class="flex items-center justify-between px-3 py-2">
            <div>
                <p class="text-sm font-bold text-slate-950">Notificações</p>
                <p class="text-xs text-slate-500">{{ $count }} não lidas</p>
            </div>
            <a href="{{ route('notifications.index') }}" class="text-xs font-bold text-cyan-800 hover:text-cyan-950">Ver todas</a>
        </div>
        <div class="my-2 border-t border-slate-100"></div>
        <div class="max-h-96 space-y-2 overflow-y-auto">
            @forelse ($notifications as $notification)
                @php($data = $notification->data)
                <a href="{{ route('notifications.show', $notification) }}" class="block rounded-[var(--nc-radius-sm)] border border-slate-100 p-3 hover:bg-slate-50">
                    <div class="flex items-center gap-2">
                        @if (! $notification->read_at)
                            <span class="size-2 rounded-full bg-cyan-700"></span>
                        @endif
                        <p class="min-w-0 flex-1 truncate text-sm font-bold text-slate-900">{{ $data['title'] ?? 'Notificação' }}</p>
                        <x-notifications.notification-severity-badge :severity="$data['severity'] ?? 'info'" />
                    </div>
                    <p class="mt-1 line-clamp-2 text-xs leading-5 text-slate-500">{{ $data['message'] ?? '' }}</p>
                </a>
            @empty
                <div class="px-3 py-8 text-center">
                    <x-ui.icon name="bell" size="22" class="mx-auto text-slate-300" />
                    <p class="mt-2 text-sm font-semibold text-slate-700">Nada pendente</p>
                </div>
            @endforelse
        </div>
        @if ($count > 0)
            <form method="POST" action="{{ route('notifications.read-all') }}" class="mt-2 border-t border-slate-100 pt-2">
                @csrf
                @method('PATCH')
                <button type="submit" class="w-full rounded-[var(--nc-radius-sm)] px-3 py-2 text-sm font-bold text-slate-700 hover:bg-slate-50">Marcar todas como lidas</button>
            </form>
        @endif
    </div>
</div>
