@php
    $breadcrumbs = [
        ['label' => 'Dashboard', 'url' => route('home')],
        ['label' => 'Administração'],
        ['label' => 'Segurança'],
    ];
@endphp

<x-layouts.app title="Segurança Administrativa" active="security" :breadcrumbs="$breadcrumbs">
    <x-slot:actions>
        <x-ui.button href="{{ route('administration.sessions.index') }}" variant="secondary" icon="activity">Sessões</x-ui.button>
        <x-ui.button href="{{ route('administration.permissions.index') }}" variant="secondary" icon="key-round">Matriz RBAC</x-ui.button>
    </x-slot:actions>

    <div class="space-y-6">
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-6">
            @foreach ($cards as $card)
                <x-ui.stat-card :label="$card['label']" :value="$card['value']" :icon="$card['icon']" :tone="$card['tone']" />
            @endforeach
        </div>

        <div class="grid gap-6 xl:grid-cols-[1fr_420px]">
            <x-ui.card title="Status de Segurança" subtitle="Leitura operacional dos pilares administrativos atuais.">
                <div class="grid gap-3 md:grid-cols-2">
                    @foreach ($checks as $check)
                        <div class="rounded-[var(--nc-radius-sm)] border border-slate-200 bg-white p-4">
                            <div class="flex items-center justify-between gap-3">
                                <p class="font-semibold text-slate-950">{{ $check['label'] }}</p>
                                <x-ui.badge :variant="$check['status'] ? 'success' : 'danger'" dot>
                                    {{ $check['status'] ? 'OK' : 'Atencao' }}
                                </x-ui.badge>
                            </div>
                            <p class="mt-2 text-sm leading-6 text-slate-500">{{ $check['detail'] }}</p>
                        </div>
                    @endforeach
                </div>
            </x-ui.card>

            <x-ui.card title="Recomendações" subtitle="Governança preparada para auditoria completa.">
                <div class="space-y-3">
                    @foreach ($recommendations as $recommendation)
                        <div class="flex gap-3 rounded-[var(--nc-radius-sm)] bg-slate-50 p-3">
                            <span class="mt-0.5 flex size-7 items-center justify-center rounded-full bg-teal-50 text-teal-700 ring-1 ring-teal-100">
                                <x-ui.icon name="shield-check" size="15" />
                            </span>
                            <p class="text-sm leading-6 text-slate-600">{{ $recommendation }}</p>
                        </div>
                    @endforeach
                </div>
            </x-ui.card>
        </div>
    </div>
</x-layouts.app>
