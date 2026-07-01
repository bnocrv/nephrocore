<header class="sticky top-0 z-30 border-b border-slate-200 bg-white/95 backdrop-blur">
    <div class="flex h-16 items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
        <div class="flex min-w-0 items-center gap-3">
            <details class="relative lg:hidden">
                <summary class="flex h-10 w-10 cursor-pointer list-none items-center justify-center rounded-md border border-slate-300 bg-white text-sm font-bold text-slate-700">
                    ME
                </summary>
                <div class="absolute left-0 top-12 z-40 w-80 max-w-[calc(100vw-2rem)] rounded-lg border border-slate-800 bg-slate-950 p-3 shadow-xl">
                    <nav class="max-h-[70vh] space-y-5 overflow-y-auto">
                        @include('admin.partials.sidebar-navigation')
                    </nav>
                </div>
            </details>

            <div class="min-w-0">
                <p class="text-xs font-semibold uppercase tracking-wide text-cyan-800">NephroCore</p>
                <p class="truncate text-sm font-medium text-slate-500">{{ $title }}</p>
            </div>
        </div>

        <div class="flex items-center gap-3">
            <div class="hidden text-right sm:block">
                <p class="text-sm font-semibold text-slate-950">{{ auth()->user()?->full_name }}</p>
                <p class="text-xs text-slate-500">{{ auth()->user()?->role }}</p>
            </div>
            <div class="grid h-9 w-9 place-items-center rounded-md bg-cyan-50 text-xs font-bold text-cyan-800 ring-1 ring-cyan-100">
                {{ strtoupper(substr(auth()->user()?->first_name ?? 'U', 0, 1).substr(auth()->user()?->last_name ?? 'S', 0, 1)) }}
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <x-ui.button variant="secondary" class="px-3">Sair</x-ui.button>
            </form>
        </div>
    </div>
</header>
