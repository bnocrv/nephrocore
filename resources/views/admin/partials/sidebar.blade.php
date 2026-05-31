<aside class="hidden w-72 shrink-0 border-r border-slate-800 bg-slate-950 text-slate-100 lg:flex lg:flex-col">
    <div class="border-b border-slate-800 px-5 py-5">
        <a href="{{ route('admin.dashboard') }}" class="block text-xl font-bold tracking-normal">NephroCore</a>
        <p class="mt-1 text-sm text-slate-400">Gestao nefrologica integrada</p>
    </div>

    <nav class="flex-1 space-y-5 overflow-y-auto px-4 py-5">
        @include('admin.partials.sidebar-navigation')
    </nav>

    <div class="border-t border-slate-800 px-5 py-4 text-xs leading-5 text-slate-500">
        Ambiente seguro com controle de acesso por perfil e permissao.
    </div>
</aside>
