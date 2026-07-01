@props(['active' => 'dashboard'])

@php
    $user = auth()->user();
    $items = collect(\App\Shared\Support\RbacMatrix::navigation())
        ->filter(fn (array $item): bool => $user?->hasPermission($item['permission']) ?? false);
@endphp

<aside class="fixed inset-y-0 left-0 z-40 w-72 -translate-x-full bg-[var(--nc-sidebar)] text-white shadow-2xl transition-transform duration-200 lg:sticky lg:translate-x-0"
       data-sidebar-panel>
    <div class="flex h-full flex-col bg-[linear-gradient(180deg,#111827_0%,#172033_52%,#111827_100%)]">
        <div class="flex h-20 items-center justify-between border-b border-white/10 px-5">
            <a href="{{ route('home') }}" class="flex min-w-0 items-center gap-3">
                <span class="flex size-11 items-center justify-center rounded-[var(--nc-radius-md)] bg-blue-400/14 text-blue-100 ring-1 ring-blue-200/20">
                    <x-ui.icon name="activity" size="22" />
                </span>
                <span class="min-w-0">
                    <span class="block truncate text-lg font-bold tracking-normal">NephroCore</span>
                    <span class="block truncate text-xs font-medium text-[var(--nc-sidebar-muted)]">Operação nefrológica</span>
                </span>
            </a>
            <button type="button" class="nc-transition rounded-md p-2 text-slate-300 hover:bg-white/10 hover:text-white lg:hidden" data-sidebar-close aria-label="Fechar menu">
                <x-ui.icon name="x" size="20" />
            </button>
        </div>

        <nav class="nc-scrollbar flex-1 space-y-1 overflow-y-auto px-3 py-5" aria-label="Navegação principal">
            @foreach ($items as $item)
                <x-navigation.sidebar-item
                    :href="$item['href']"
                    :label="$item['label']"
                    :icon="$item['icon']"
                    :badge="$item['badge'] ?? null"
                    :active="$active === $item['key']"
                />
            @endforeach
        </nav>

        <div class="border-t border-white/10 p-4">
            <div class="rounded-[var(--nc-radius-md)] border border-white/10 bg-white/[.07] p-4 shadow-inner">
                <div class="flex items-center gap-2 text-sm font-semibold text-white">
                    <span class="nc-status-dot"></span>
                    Sistema online
                </div>
                <p class="mt-2 text-xs leading-5 text-[var(--nc-sidebar-muted)]">Filas, pacientes, sessões e faturamento em uma rotina operacional.</p>
            </div>
        </div>
    </div>
</aside>
