@php
    $breadcrumbs = [
        ['label' => 'Dashboard', 'url' => route('home')],
        ['label' => 'Administração'],
        ['label' => 'Usuarios', 'url' => route('administration.users.index')],
        ['label' => $user->full_name],
    ];
@endphp

<x-layouts.app title="Perfil Administrativo" active="administration" :breadcrumbs="$breadcrumbs">
    <x-slot:actions>
        <x-ui.button href="{{ route('administration.users.edit', $user) }}" variant="secondary" icon="pencil">Editar usuario</x-ui.button>
    </x-slot:actions>

    <div class="grid gap-6 xl:grid-cols-[1fr_380px]">
        <x-ui.card title="Identidade corporativa" subtitle="Visao administrativa do usuario e postura de acesso.">
            <div class="flex flex-col gap-6 md:flex-row md:items-center">
                <div class="flex size-20 items-center justify-center overflow-hidden rounded-full bg-teal-50 text-2xl font-bold text-teal-700 ring-1 ring-teal-100">
                    @if ($user->avatar_url)
                        <img src="{{ $user->avatar_url }}" alt="{{ $user->full_name }}" class="size-full object-cover">
                    @else
                        {{ str($user->first_name)->substr(0, 1) }}{{ str($user->last_name)->substr(0, 1) }}
                    @endif
                </div>
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-xl font-bold text-slate-950">{{ $user->full_name }}</h2>
                        @if ($user->isMaster())
                            <x-ui.badge variant="warning" dot>Master Protegido</x-ui.badge>
                        @endif
                        <x-ui.badge :variant="$user->active_for_auth ? 'success' : 'danger'" dot>{{ $user->active_for_auth ? 'Ativo' : 'Inativo' }}</x-ui.badge>
                    </div>
                    <p class="mt-1 text-sm text-slate-500">{{ $user->email }}</p>
                    <div class="mt-4 grid gap-3 text-sm md:grid-cols-2">
                        <div><span class="text-slate-500">Telefone</span><strong class="block text-slate-900">{{ $user->phone ?: 'Nao informado' }}</strong></div>
                        <div><span class="text-slate-500">Documento</span><strong class="block text-slate-900">{{ $user->document ?: $user->cpf ?: 'Nao informado' }}</strong></div>
                        <div><span class="text-slate-500">Timezone</span><strong class="block text-slate-900">{{ $user->timezone }}</strong></div>
                        <div><span class="text-slate-500">Locale</span><strong class="block text-slate-900">{{ $user->locale }}</strong></div>
                    </div>
                </div>
            </div>
        </x-ui.card>

        <x-ui.card title="Acoes administrativas" subtitle="Operacoes sensiveis exigem confirmacao de senha.">
            <div class="space-y-3">
                @if (auth()->id() !== $user->id)
                    <form method="POST" action="{{ $user->active_for_auth ? route('administration.users.deactivate', $user) : route('administration.users.activate', $user) }}">
                        @csrf
                        @method('PATCH')
                        <x-ui.button class="w-full" variant="{{ $user->active_for_auth ? 'danger' : 'secondary' }}" icon="{{ $user->active_for_auth ? 'lock' : 'unlock' }}">
                            {{ $user->active_for_auth ? 'Desativar usuario' : 'Ativar usuario' }}
                        </x-ui.button>
                    </form>
                    <form method="POST" action="{{ route('administration.users.reset-password', $user) }}">
                        @csrf
                        <x-ui.button class="w-full" variant="secondary" icon="key-round">Gerar senha temporaria</x-ui.button>
                    </form>
                    <form method="POST" action="{{ route('administration.users.force-logout', $user) }}">
                        @csrf
                        <x-ui.button class="w-full" variant="secondary" icon="log-out">Forcar logout</x-ui.button>
                    </form>
                @endif
                <x-ui.button class="w-full" variant="ghost" icon="mail">Reenviar instrucoes</x-ui.button>
            </div>
        </x-ui.card>
    </div>

    <div class="mt-6 grid gap-6 xl:grid-cols-2">
        <x-ui.card title="Controle de acesso" subtitle="Roles, permissoes e sessoes administrativas.">
            <div class="grid gap-4 md:grid-cols-3">
                <div class="rounded-[var(--nc-radius-sm)] bg-slate-50 p-4">
                    <p class="text-xs font-semibold uppercase text-slate-500">Perfil</p>
                    <p class="mt-2 text-sm font-bold text-slate-950">{{ $user->roles->first()?->display_name ?? str($user->role)->headline() }}</p>
                </div>
                <div class="rounded-[var(--nc-radius-sm)] bg-slate-50 p-4">
                    <p class="text-xs font-semibold uppercase text-slate-500">Sessões</p>
                    <p class="mt-2 text-sm font-bold text-slate-950">{{ $sessionCount }} ativa(s)</p>
                </div>
                <div class="rounded-[var(--nc-radius-sm)] bg-slate-50 p-4">
                    <p class="text-xs font-semibold uppercase text-slate-500">Ultimo login</p>
                    <p class="mt-2 text-sm font-bold text-slate-950">{{ $user->last_login_at?->format('d/m/Y H:i') ?? 'Sem registro' }}</p>
                </div>
            </div>
        </x-ui.card>

        <x-ui.card title="Governança" subtitle="Preparado para trilha de auditoria completa no Prompt 7.">
            <div class="space-y-3">
                <x-dashboard.status-row label="Protecao master" value="{{ $user->isMaster() ? 'Ativa' : 'Nao aplicavel' }}" icon="shield-check" />
                <x-dashboard.status-row label="Troca obrigatoria de senha" value="{{ $user->must_change_password ? 'Sim' : 'Nao' }}" icon="key-round" status="info" />
                <x-dashboard.status-row label="IP ultimo login" value="{{ $user->last_login_ip ?: 'Nao registrado' }}" icon="database" status="neutral" />
            </div>
        </x-ui.card>
    </div>
</x-layouts.app>
