<x-layouts.app title="Preferências de Notificação" active="profile" :breadcrumbs="[['label' => 'Perfil', 'href' => route('profile.edit')], ['label' => 'Notificações']]">
    <x-ui.card title="Canais por Categoria" subtitle="Configure painel, email e toasts. Segurança crítica permanece sempre ativa no painel.">
        <form method="POST" action="{{ route('profile.notifications.update') }}" class="space-y-3">
            @csrf
            @method('PUT')
            <div class="overflow-hidden rounded-[var(--nc-radius-md)] border border-slate-200">
                <table class="w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-bold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Categoria</th>
                            <th class="px-4 py-3 text-center">Ativa</th>
                            <th class="px-4 py-3 text-center">Painel</th>
                            <th class="px-4 py-3 text-center">Email</th>
                            <th class="px-4 py-3 text-center">Toast</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @foreach ($preferences as $preference)
                            <tr>
                                <td class="px-4 py-4">
                                    <p class="font-bold text-slate-950">{{ $preference['label'] }}</p>
                                    @if ($preference['locked'])
                                        <p class="text-xs text-slate-500">Alertas críticos de segurança não podem ser desativados.</p>
                                    @endif
                                </td>
                                @foreach (['enabled', 'database_enabled', 'email_enabled', 'toast_enabled'] as $field)
                                    <td class="px-4 py-4 text-center">
                                        <x-notifications.preference-toggle
                                            :name="'preferences['.$preference['category'].']['.$field.']'"
                                            :checked="$preference[$field]"
                                            :disabled="$preference['locked'] && in_array($field, ['enabled', 'database_enabled', 'toast_enabled'], true)" />
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="flex justify-end">
                <x-ui.button type="submit" icon="save">Salvar preferências</x-ui.button>
            </div>
        </form>
    </x-ui.card>
</x-layouts.app>
