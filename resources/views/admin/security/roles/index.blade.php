<x-layouts.admin title="Permissoes e Perfis">
    <section class="grid gap-5 xl:grid-cols-2">
        @foreach ($roles as $role)
            <x-ui.card>
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h2 class="text-lg font-bold text-slate-950">{{ $role->name }}</h2>
                        <p class="mt-1 text-sm text-slate-500">{{ $role->description }}</p>
                    </div>
                    <x-ui.badge-status status="info">{{ $role->slug }}</x-ui.badge-status>
                </div>

                <dl class="mt-4 grid grid-cols-2 gap-3 text-sm">
                    <div class="rounded-md bg-slate-50 p-3">
                        <dt class="text-slate-500">Usuarios</dt>
                        <dd class="mt-1 text-xl font-bold">{{ $role->users_count }}</dd>
                    </div>
                    <div class="rounded-md bg-slate-50 p-3">
                        <dt class="text-slate-500">Permissoes</dt>
                        <dd class="mt-1 text-xl font-bold">{{ $role->permissions_count }}</dd>
                    </div>
                </dl>

                <div class="mt-5 space-y-4">
                    @foreach ($role->permissions->groupBy('module') as $module => $permissions)
                        <div>
                            <p class="text-xs font-semibold uppercase text-slate-500">{{ $module }}</p>
                            <div class="mt-2 flex flex-wrap gap-2">
                                @foreach ($permissions as $permission)
                                    <x-ui.badge-status status="neutral">{{ $permission->slug }}</x-ui.badge-status>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </x-ui.card>
        @endforeach
    </section>
</x-layouts.admin>
