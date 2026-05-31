<header class="border-b border-slate-200 bg-white">
    <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-3 px-4 py-4 sm:px-6 lg:px-8">
        <a href="{{ route('patient-portal.dashboard') }}" class="text-lg font-semibold text-slate-950">NephroCore <span class="text-sm font-medium text-slate-500">Portal</span></a>
        @auth('patient')
            <x-patient-portal.nav />
            <form method="POST" action="{{ route('patient-portal.logout') }}">@csrf <button class="rounded-[var(--nc-radius-sm)] border border-slate-200 px-3 py-2 text-sm font-semibold text-slate-700">Sair</button></form>
        @endauth
    </div>
</header>
