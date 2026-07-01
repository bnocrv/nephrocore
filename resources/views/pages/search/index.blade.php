@php
    $groups = [
        ['title' => 'Pacientes', 'items' => $patients],
        ['title' => 'Sessões HD', 'items' => $sessions],
        ['title' => 'Guias TISS', 'items' => $guides],
        ['title' => 'Módulos', 'items' => $modules],
    ];
    $total = collect($groups)->sum(fn (array $group) => $group['items']->count());
@endphp

<x-layouts.app title="Busca" active="dashboard" :breadcrumbs="[['label' => 'Busca']]">
    <div class="space-y-6">
        <x-ui.page-intro
            icon="search"
            title="Busca global"
            description="Localize registros operacionais sem sair do fluxo de trabalho."
        >
            @if ($term !== '')
                <x-ui.badge variant="{{ $total > 0 ? 'success' : 'neutral' }}" dot>{{ $total }} resultado(s)</x-ui.badge>
            @endif
        </x-ui.page-intro>

        <section class="border-y border-[var(--nc-border)] bg-white px-4 py-4 shadow-[var(--nc-shadow-xs)] sm:rounded-[var(--nc-radius-md)] sm:border">
            <form method="GET" action="{{ route('search') }}" class="grid gap-3 sm:grid-cols-[1fr_auto]">
                <div class="relative">
                    <x-ui.icon name="search" size="18" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" />
                    <input type="search" name="q" value="{{ $term }}" autofocus placeholder="Buscar paciente, sessão, guia ou módulo"
                           class="nc-focus-ring h-11 w-full rounded-[var(--nc-radius-md)] border border-[var(--nc-border)] bg-white pl-10 pr-4 text-sm text-slate-900 placeholder:text-slate-400">
                </div>
                <x-ui.button icon="search">Buscar</x-ui.button>
            </form>
        </section>

        @if ($term === '')
            <x-ui.empty-state icon="search" title="Digite algo para pesquisar" description="Use nome, CPF, matrícula, número de sessão, número de guia ou nome de módulo." />
        @elseif ($total === 0)
            <x-ui.empty-state icon="search" title="Nenhum resultado encontrado" description="Tente buscar por outro termo ou confira se seu perfil possui permissão para ver esses dados." />
        @else
            <div class="grid gap-4 xl:grid-cols-2">
                @foreach ($groups as $group)
                    @if ($group['items']->isNotEmpty())
                        <x-ui.card :title="$group['title']" :subtitle="$group['items']->count().' resultado(s)'">
                            <div class="divide-y divide-slate-100">
                                @foreach ($group['items'] as $item)
                                    <a href="{{ $item['href'] }}" class="group flex items-center gap-3 rounded-[var(--nc-radius-sm)] px-2 py-3 transition hover:bg-slate-50">
                                        <span class="flex size-10 shrink-0 items-center justify-center rounded-[var(--nc-radius-sm)] bg-blue-50 text-blue-700">
                                            <x-ui.icon :name="$item['icon']" size="18" />
                                        </span>
                                        <span class="min-w-0 flex-1">
                                            <span class="block truncate text-sm font-semibold text-slate-950">{{ $item['title'] }}</span>
                                            <span class="block truncate text-xs text-slate-500">{{ $item['subtitle'] ?: 'Abrir registro' }}</span>
                                        </span>
                                        <x-ui.icon name="arrow-right" size="16" class="text-slate-300 transition group-hover:translate-x-0.5 group-hover:text-slate-500" />
                                    </a>
                                @endforeach
                            </div>
                        </x-ui.card>
                    @endif
                @endforeach
            </div>
        @endif
    </div>
</x-layouts.app>
