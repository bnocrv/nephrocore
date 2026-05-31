@php
    $breadcrumbs = [
        ['label' => 'Dashboard', 'url' => route('home')],
        ['label' => 'Administração'],
        ['label' => 'Sessões'],
    ];
@endphp

<x-layouts.app title="Sessões Administrativas" active="security" :breadcrumbs="$breadcrumbs">
    <div class="space-y-6">
        <x-ui.card padding="p-5">
            <form method="GET" action="{{ route('administration.sessions.index') }}" class="grid gap-4 lg:grid-cols-[1fr_auto] lg:items-end">
                <x-ui.input name="search" label="Buscar sessao" :value="$search" placeholder="Usuario, e-mail ou IP" />
                <x-ui.button icon="search">Filtrar</x-ui.button>
            </form>
        </x-ui.card>

        <x-ui.table :columns="['Usuario', 'IP', 'Dispositivo', 'Ultimo acesso', 'Status', 'Acao']">
            @forelse ($sessions as $session)
                <tr class="transition hover:bg-slate-50/80">
                    <td class="px-5 py-4">
                        <div class="font-semibold text-slate-950">{{ $session['user_name'] }}</div>
                        <div class="text-xs text-slate-500">{{ $session['email'] ?: 'Sem usuario vinculado' }}</div>
                    </td>
                    <td class="px-5 py-4 text-slate-600">{{ $session['ip_address'] }}</td>
                    <td class="max-w-md px-5 py-4">
                        <p class="truncate text-sm text-slate-700">{{ $session['user_agent'] }}</p>
                        <p class="mt-1 text-xs text-slate-400">ID {{ $session['short_id'] }}</p>
                    </td>
                    <td class="px-5 py-4 text-slate-600">
                        {{ $session['last_activity']->format('d/m/Y H:i') }}
                        <span class="block text-xs text-slate-400">{{ $session['duration'] }}</span>
                    </td>
                    <td class="px-5 py-4">
                        <x-ui.badge :variant="$session['is_recent'] ? 'success' : 'neutral'" dot>
                            {{ $session['is_recent'] ? 'Recente' : 'Ociosa' }}
                        </x-ui.badge>
                    </td>
                    <td class="px-5 py-4">
                        <form method="POST" action="{{ route('administration.sessions.destroy', $session['id']) }}">
                            @csrf
                            @method('DELETE')
                            <x-ui.button variant="secondary" size="sm" icon="log-out">Encerrar</x-ui.button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="px-5 py-12">
                        <x-ui.empty-state icon="activity" title="Nenhuma sessao ativa" description="Nao ha sessoes administrativas registradas no momento." />
                    </td>
                </tr>
            @endforelse
        </x-ui.table>
    </div>
</x-layouts.app>
