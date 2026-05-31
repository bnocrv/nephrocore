@php
    $breadcrumbs = [
        ['label' => 'Dashboard', 'url' => route('home')],
        ['label' => 'Administração'],
        ['label' => 'Usuarios'],
    ];
@endphp

<x-layouts.app title="Gestao de Usuarios" active="administration" :breadcrumbs="$breadcrumbs">
    <x-slot:actions>
        <x-ui.button href="{{ route('administration.security.index') }}" variant="secondary" icon="shield-check">Segurança</x-ui.button>
        <x-ui.button href="{{ route('administration.sessions.index') }}" variant="secondary" icon="activity">Sessões</x-ui.button>
        <x-ui.button href="{{ route('administration.permissions.index') }}" variant="secondary" icon="shield-check">Matriz RBAC</x-ui.button>
        <x-ui.button href="{{ route('administration.users.create') }}" icon="user-plus">Novo usuario</x-ui.button>
    </x-slot:actions>

    <div class="space-y-6">
        <x-ui.card padding="p-5">
            <form method="GET" action="{{ route('administration.users.index') }}" class="grid gap-4 lg:grid-cols-[1fr_220px_180px_180px_auto] lg:items-end">
                <x-ui.input name="search" label="Busca operacional" :value="$filters['search'] ?? ''" placeholder="Nome, e-mail, documento ou telefone" />
                <x-ui.select name="role" label="Perfil">
                    <option value="">Todos os perfis</option>
                    @foreach ($roles as $role)
                        <option value="{{ $role->name }}" @selected(($filters['role'] ?? '') === $role->name)>{{ $role->display_name }}</option>
                    @endforeach
                </x-ui.select>
                <x-ui.select name="status" label="Status">
                    <option value="">Todos</option>
                    <option value="active" @selected(($filters['status'] ?? '') === 'active')>Ativos</option>
                    <option value="inactive" @selected(($filters['status'] ?? '') === 'inactive')>Inativos</option>
                </x-ui.select>
                <x-ui.select name="protected" label="Protecao">
                    <option value="">Todos</option>
                    <option value="yes" @selected(($filters['protected'] ?? '') === 'yes')>Protegidos</option>
                </x-ui.select>
                <x-ui.button type="submit" icon="search">Filtrar</x-ui.button>
            </form>
        </x-ui.card>

        <x-ui.table :columns="['Usuário', 'Perfil', 'Status', 'Último login', 'Sessões', 'Governança']">
            @forelse ($users as $user)
                <tr class="transition hover:bg-slate-50/80">
                    <td class="px-5 py-4">
                        <div class="flex items-center gap-3">
                            <div class="flex size-11 items-center justify-center overflow-hidden rounded-full bg-teal-50 text-sm font-bold text-teal-700 ring-1 ring-teal-100">
                                @if ($user->avatar_url)
                                    <img src="{{ $user->avatar_url }}" alt="{{ $user->full_name }}" class="size-full object-cover">
                                @else
                                    {{ str($user->first_name)->substr(0, 1) }}{{ str($user->last_name)->substr(0, 1) }}
                                @endif
                            </div>
                            <div>
                                <div class="font-semibold text-slate-950">{{ $user->full_name }}</div>
                                <div class="text-xs text-slate-500">{{ $user->email }}</div>
                                @if ($user->isMaster())
                                    <div class="mt-1">
                                        <x-ui.badge variant="warning" dot>Master Protegido</x-ui.badge>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </td>
                    <td class="px-5 py-4">
                        <x-ui.badge variant="info">{{ $user->roles->first()?->display_name ?? str($user->role)->headline() }}</x-ui.badge>
                    </td>
                    <td class="px-5 py-4">
                        <x-ui.badge :variant="$user->active_for_auth ? 'success' : 'danger'" dot>
                            {{ $user->active_for_auth ? 'Ativo' : 'Inativo' }}
                        </x-ui.badge>
                    </td>
                    <td class="px-5 py-4 text-slate-600">
                        <x-ui.badge variant="neutral">{{ $user->last_login_at?->format('d/m/Y H:i') ?? 'Sem login' }}</x-ui.badge>
                    </td>
                    <td class="px-5 py-4">
                        <x-ui.badge variant="{{ ($sessionCounts[$user->id] ?? 0) > 0 ? 'primary' : 'neutral' }}">
                            {{ $sessionCounts[$user->id] ?? 0 }} ativa(s)
                        </x-ui.badge>
                    </td>
                    <td class="px-5 py-4">
                        <div class="flex flex-wrap items-center gap-2">
                            <x-ui.button href="{{ route('administration.users.show', $user) }}" variant="ghost" size="sm" icon="search">Ver</x-ui.button>
                            <x-ui.button href="{{ route('administration.users.edit', $user) }}" variant="secondary" size="sm" icon="pencil">Editar</x-ui.button>
                            @if (auth()->id() !== $user->id)
                                <form method="POST" action="{{ $user->active_for_auth ? route('administration.users.deactivate', $user) : route('administration.users.activate', $user) }}">
                                    @csrf
                                    @method('PATCH')
                                    <x-ui.button variant="{{ $user->active_for_auth ? 'danger' : 'secondary' }}" size="sm" icon="{{ $user->active_for_auth ? 'lock' : 'unlock' }}">
                                        {{ $user->active_for_auth ? 'Desativar' : 'Ativar' }}
                                    </x-ui.button>
                                </form>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="px-5 py-12">
                        <x-ui.empty-state icon="users" title="Nenhum usuario encontrado" description="Ajuste os filtros ou crie uma nova conta operacional." />
                    </td>
                </tr>
            @endforelse
        </x-ui.table>

        {{ $users->links() }}
    </div>
</x-layouts.app>
