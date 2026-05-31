@props(['summary', 'security'])

<section {{ $attributes->merge(['class' => 'overflow-hidden rounded-[var(--nc-radius-lg)] border border-[var(--nc-border)] bg-slate-950 text-white shadow-[var(--nc-shadow-md)]']) }}>
    <div class="grid gap-6 p-6 lg:grid-cols-[1fr_380px] lg:p-8">
        <div>
            <x-ui.badge variant="primary" dot>NephroCore Executive Intelligence</x-ui.badge>
            <h2 class="mt-5 max-w-4xl text-3xl font-bold tracking-normal sm:text-4xl">Painel executivo para governança nefrológica.</h2>
            <p class="mt-4 max-w-3xl text-base leading-7 text-slate-300">{{ $summary['headline'] }}</p>
            <div class="mt-6 flex flex-wrap gap-3">
                <x-ui.badge variant="success" dot>Sistema online</x-ui.badge>
                <x-ui.badge variant="neutral">{{ $summary['generatedAt'] }}</x-ui.badge>
            </div>
        </div>
        <div class="rounded-[var(--nc-radius-md)] border border-white/10 bg-white/8 p-5">
            <p class="text-sm font-semibold text-slate-300">Contexto do acesso</p>
            <div class="mt-5 space-y-3">
                <div class="flex items-center justify-between gap-4 text-sm"><span class="text-slate-400">Usuário</span><strong class="text-right">{{ $summary['name'] }}</strong></div>
                <div class="flex items-center justify-between gap-4 text-sm"><span class="text-slate-400">Perfil</span><strong>{{ $summary['role'] }}</strong></div>
                <div class="flex items-center justify-between gap-4 text-sm"><span class="text-slate-400">Ambiente</span><strong>{{ $summary['environment'] }}</strong></div>
                <div class="flex items-center justify-between gap-4 text-sm"><span class="text-slate-400">Último login</span><strong>{{ $summary['lastLogin'] }}</strong></div>
                <div class="flex items-center justify-between gap-4 text-sm"><span class="text-slate-400">Masters ativos</span><strong>{{ $security['activeMasters'] }}</strong></div>
                <div class="flex items-center justify-between gap-4 text-sm"><span class="text-slate-400">Sessões</span><strong>{{ $security['activeSessions'] }}</strong></div>
            </div>
        </div>
    </div>
</section>
