<x-layouts.admin title="Usuarios">
    <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <form method="GET" class="flex w-full max-w-md gap-2">
            <input name="search" value="{{ $search }}" placeholder="Buscar por nome ou e-mail"
                   class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm outline-none focus:border-cyan-700 focus:ring-2 focus:ring-cyan-100">
            <button class="rounded-md bg-slate-900 px-4 py-2 text-sm font-semibold text-white">Buscar</button>
        </form>

        @can('create', App\Models\User::class)
            <a href="{{ route('admin.security.users.create') }}" class="rounded-md bg-cyan-700 px-4 py-2 text-sm font-semibold text-white hover:bg-cyan-800">
                Novo usuario
            </a>
        @endcan
    </div>

    @if (session('status'))
        <div class="mb-4 rounded-md border border-cyan-200 bg-cyan-50 px-4 py-3 text-sm text-cyan-900">{{ session('status') }}</div>
    @endif

    <section class="overflow-hidden rounded-lg border border-slate-200 bg-white">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-500">
                <tr>
                    <th class="px-4 py-3">Usuario</th>
                    <th class="px-4 py-3">Perfil</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Ultimo login</th>
                    <th class="px-4 py-3 text-right">Acoes</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($users as $user)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3">
                            <p class="font-semibold text-slate-950">{{ $user->full_name }}</p>
                            <p class="text-slate-500">{{ $user->email }}</p>
                        </td>
                        <td class="px-4 py-3">
                            <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700">{{ $user->role }}</span>
                        </td>
                        <td class="px-4 py-3">
                            @if ($user->is_active)
                                <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700">Ativo</span>
                            @else
                                <span class="rounded-full bg-red-50 px-2.5 py-1 text-xs font-semibold text-red-700">Inativo</span>
                            @endif
                            @if ($user->must_change_password)
                                <span class="ml-1 rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-700">Trocar senha</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-slate-600">
                            {{ $user->last_login_at?->format('d/m/Y H:i') ?? 'Nunca' }}
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex justify-end gap-2">
                                @can('update', $user)
                                    <a href="{{ route('admin.security.users.edit', $user) }}" class="rounded-md border border-slate-300 px-3 py-1.5 font-medium text-slate-700 hover:bg-slate-50">Editar</a>
                                @endcan
                                @can('toggle', $user)
                                    <form method="POST" action="{{ route('admin.security.users.status', $user) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button class="rounded-md border border-slate-300 px-3 py-1.5 font-medium text-slate-700 hover:bg-slate-50">
                                            {{ $user->is_active ? 'Inativar' : 'Ativar' }}
                                        </button>
                                    </form>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-10 text-center text-slate-500">Nenhum usuario encontrado.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </section>

    <div class="mt-4">{{ $users->links() }}</div>
</x-layouts.admin>
