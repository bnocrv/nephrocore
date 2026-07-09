@props(['title' => 'Dashboard'])

@php
    $user = auth()->user();
    $userName = $user?->full_name ?? 'Equipe NephroCore';
    $roleLabel = $user?->roles->first()?->display_name ?? ($user?->role ? str($user->role)->headline() : 'Operação local');
    $initials = collect(explode(' ', $userName))->filter()->map(fn ($part) => mb_substr($part, 0, 1))->take(2)->implode('');
    $notificationService = app(\App\Modules\Core\Services\NotificationService::class);
    $unreadNotifications = $user && $user->hasPermission('notifications.view') ? $notificationService->unreadCount($user) : 0;
    $recentNotifications = $user && $user->hasPermission('notifications.view') ? $notificationService->recent($user) : collect();
@endphp

<header class="sticky top-0 z-30 border-b border-[var(--nc-border)] bg-white/86 shadow-[0_1px_0_rgba(16,35,31,.04)] backdrop-blur-xl">
    <div class="flex min-h-16 items-center gap-3 px-4 py-3 sm:px-6 lg:min-h-18 lg:px-8">
        <button type="button" class="nc-transition flex size-10 shrink-0 items-center justify-center rounded-[var(--nc-radius-sm)] border border-[var(--nc-border)] bg-white text-slate-700 hover:bg-slate-50 lg:hidden" data-sidebar-open aria-label="Abrir menu">
            <x-ui.icon name="menu" size="20" />
        </button>

        <div class="min-w-0 flex-1">
            <form method="GET" action="{{ route('search') }}" class="relative max-w-2xl">
                <x-ui.icon name="search" size="18" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" />
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Buscar paciente, sessão, guia ou módulo"
                       class="nc-focus-ring h-10 w-full rounded-[var(--nc-radius-md)] border border-[var(--nc-border)] bg-white/95 pl-10 pr-4 text-sm text-slate-900 shadow-[var(--nc-shadow-xs)] placeholder:text-slate-400 sm:h-11">
            </form>
        </div>

        <div class="hidden shrink-0 items-center gap-2 lg:flex">
            <x-ui.badge variant="success" dot>{{ strtoupper(app()->environment()) }}</x-ui.badge>
            <x-ui.badge variant="primary" dot>Online</x-ui.badge>
            @if ($user?->hasPermission('security.view'))
                <a href="{{ route('administration.security.index') }}" class="nc-transition flex size-10 items-center justify-center rounded-[var(--nc-radius-sm)] border border-[var(--nc-border)] bg-white text-slate-600 hover:bg-slate-50" aria-label="Segurança">
                    <x-ui.icon name="shield-check" size="18" />
                </a>
            @endif
            @if ($user?->hasPermission('notifications.view'))
                <x-notifications.notification-dropdown :notifications="$recentNotifications" :count="$unreadNotifications" />
            @endif
        </div>

        <div class="relative" data-dropdown>
            <button type="button" class="nc-transition flex shrink-0 items-center gap-3 rounded-[var(--nc-radius-md)] border border-[var(--nc-border)] bg-white px-2 py-2 shadow-[var(--nc-shadow-xs)] hover:bg-slate-50" data-dropdown-trigger aria-expanded="false">
                    <span class="flex size-8 items-center justify-center rounded-full bg-[var(--nc-primary)] text-xs font-bold text-white shadow-sm ring-2 ring-white">{{ $initials ?: 'NC' }}</span>
                <span class="hidden max-w-44 text-left md:block">
                    <span class="block text-sm font-semibold leading-4 text-slate-950">{{ $userName }}</span>
                    <span class="block text-xs text-slate-500">{{ $roleLabel }}</span>
                </span>
                <x-ui.icon name="chevron-down" size="16" class="hidden text-slate-500 md:block" />
            </button>
            <div hidden data-dropdown-panel class="absolute right-0 mt-2 w-56 rounded-[var(--nc-radius-md)] border border-[var(--nc-border)] bg-white p-2 shadow-xl">
                <div class="px-3 py-2">
                    <p class="text-sm font-semibold text-slate-950">{{ $userName }}</p>
                    <p class="text-xs text-slate-500">{{ $user?->email }}</p>
                </div>
                <div class="my-2 border-t border-slate-100"></div>
                @auth
                    <a href="{{ route('profile.edit') }}" class="block rounded-md px-3 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50">Meu perfil</a>
                    @if ($user?->hasPermission('notifications.preferences.update'))
                        <a href="{{ route('profile.notifications.edit') }}" class="block rounded-md px-3 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50">Preferências de notificação</a>
                    @endif
                @endauth
                <a href="{{ route('health') }}" class="block rounded-md px-3 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50">Health check</a>
                @auth
                    <form method="POST" action="{{ route('logout') }}" class="mt-1">
                        @csrf
                        <button type="submit" class="w-full rounded-md px-3 py-2 text-left text-sm font-semibold text-red-700 hover:bg-red-50">Sair com segurança</button>
                    </form>
                @endauth
            </div>
        </div>
    </div>
</header>
