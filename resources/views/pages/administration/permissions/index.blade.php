@php
    $breadcrumbs = [
        ['label' => 'Dashboard', 'url' => route('home')],
        ['label' => 'Administração'],
        ['label' => 'Matriz RBAC'],
    ];
@endphp

<x-layouts.app title="Matriz de Permissoes" active="administration" :breadcrumbs="$breadcrumbs">
    <div class="space-y-6">
        <div class="grid gap-4 md:grid-cols-3">
            <x-ui.stat-card label="Perfis corporativos" value="{{ $roles->count() }}" icon="shield-check" tone="primary" />
            <x-ui.stat-card label="Permissoes granulares" value="{{ $permissions->flatten(1)->count() }}" icon="key-round" tone="blue" />
            <x-ui.stat-card label="Modulos governados" value="{{ $permissions->keys()->count() }}" icon="layout-grid" tone="emerald" />
        </div>

        <x-ui.card title="Matriz visual RBAC" subtitle="Permissoes agrupadas por modulo e distribuidas por perfil. A edicao fina sera evoluida com auditoria completa.">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead>
                        <tr class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-500">
                            <th class="sticky left-0 z-10 bg-slate-50 px-4 py-3">Permissao</th>
                            @foreach ($roles as $role)
                                <th class="px-4 py-3 text-center">{{ $role->display_name }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($permissions as $module => $modulePermissions)
                            <tr>
                                <td colspan="{{ $roles->count() + 1 }}" class="bg-slate-100/80 px-4 py-2 text-xs font-bold uppercase tracking-normal text-slate-600">
                                    {{ str($module)->headline() }}
                                </td>
                            </tr>
                            @foreach ($modulePermissions as $permission)
                                <tr class="hover:bg-slate-50/80">
                                    <td class="sticky left-0 z-10 bg-white px-4 py-3">
                                        <div class="font-semibold text-slate-950">{{ $permission->display_name }}</div>
                                        <div class="text-xs text-slate-500">{{ $permission->name }}</div>
                                    </td>
                                    @foreach ($roles as $role)
                                        <td class="px-4 py-3 text-center">
                                            @if ($role->permissions->contains('name', $permission->name))
                                                <span class="inline-flex size-7 items-center justify-center rounded-full bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200">
                                                    <x-ui.icon name="check" size="15" />
                                                </span>
                                            @else
                                                <span class="inline-flex size-7 items-center justify-center rounded-full bg-slate-50 text-slate-300 ring-1 ring-slate-200">
                                                    <x-ui.icon name="minus" size="15" />
                                                </span>
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-ui.card>
    </div>
</x-layouts.app>
