<header class="border-b border-[var(--nc-border)] bg-white/90 backdrop-blur-xl">
    <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-3 px-4 py-4 sm:px-6 lg:px-8">
        <a href="{{ route('patient-portal.dashboard') }}" class="flex items-center gap-3 text-lg font-bold text-slate-950">
            <span class="flex size-9 items-center justify-center rounded-[var(--nc-radius-sm)] bg-blue-50 text-blue-800">
                <x-ui.icon name="activity" size="18" />
            </span>
            <span>NephroCore <span class="text-sm font-semibold text-slate-500">Portal</span></span>
        </a>
        @auth('patient')
            <x-patient-portal.nav />
            <form method="POST" action="{{ route('patient-portal.logout') }}">@csrf <button class="rounded-[var(--nc-radius-sm)] border border-[var(--nc-border)] bg-white px-3 py-2 text-sm font-semibold text-slate-700 shadow-[var(--nc-shadow-xs)] hover:bg-slate-50">Sair</button></form>
        @endauth
    </div>
</header>
