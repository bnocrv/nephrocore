<x-layouts.app title="Meu Perfil" active="dashboard" :breadcrumbs="[['label' => 'Conta'], ['label' => 'Meu Perfil']]">
    <div class="grid gap-6 xl:grid-cols-[360px_1fr]">
        <aside class="space-y-4">
            <x-ui.card>
                <div class="flex flex-col items-center text-center">
                    @if ($user->avatar_url)
                        <img src="{{ $user->avatar_url }}" alt="{{ $user->full_name }}" class="size-24 rounded-full object-cover ring-4 ring-teal-50">
                    @else
                        <div class="flex size-24 items-center justify-center rounded-full bg-slate-950 text-2xl font-bold text-white ring-4 ring-teal-50">
                            {{ collect(explode(' ', $user->full_name))->filter()->map(fn ($part) => mb_substr($part, 0, 1))->take(2)->implode('') }}
                        </div>
                    @endif
                    <h2 class="mt-4 text-xl font-bold text-slate-950">{{ $user->full_name }}</h2>
                    <p class="mt-1 text-sm text-slate-500">{{ $user->email }}</p>
                    <div class="mt-4 flex flex-wrap justify-center gap-2">
                        <x-ui.badge variant="primary">{{ $user->role }}</x-ui.badge>
                        <x-ui.badge variant="success" dot>{{ $user->active_for_auth ? 'Ativo' : 'Inativo' }}</x-ui.badge>
                    </div>
                </div>

                <form method="POST" action="{{ route('profile.avatar.update') }}" enctype="multipart/form-data" class="mt-6 space-y-4">
                    @csrf
                    <x-ui.input name="avatar" type="file" label="Avatar" accept="image/png,image/jpeg,image/webp" hint="PNG, JPG ou WEBP até 2MB." />
                    <x-ui.button class="w-full" variant="secondary" icon="check-circle">Atualizar avatar</x-ui.button>
                </form>
            </x-ui.card>

            <x-ui.card title="Sessões Ativas" subtitle="Sessões registradas no driver database.">
                <div class="space-y-3">
                    @forelse ($sessions as $session)
                        <div class="rounded-[var(--nc-radius-sm)] border border-slate-100 bg-slate-50 p-3">
                            <p class="text-sm font-semibold text-slate-950">{{ $session['ip_address'] ?? 'IP não informado' }}</p>
                            <p class="mt-1 truncate text-xs text-slate-500">{{ $session['user_agent'] ?? 'User agent indisponível' }}</p>
                            <p class="mt-2 text-xs font-semibold text-teal-700">{{ $session['last_activity']->format('d/m/Y H:i') }}</p>
                        </div>
                    @empty
                        <x-ui.empty-state title="Nenhuma sessão ativa" description="As sessões aparecerão aqui quando registradas pelo driver database." icon="database" />
                    @endforelse
                </div>
            </x-ui.card>
        </aside>

        <div class="space-y-6">
            <x-ui.card title="Dados do Perfil" subtitle="Informações operacionais usadas no painel NephroCore.">
                <form method="POST" action="{{ route('profile.update') }}" class="grid gap-4 md:grid-cols-2">
                    @csrf
                    @method('PUT')
                    <x-ui.input name="first_name" label="Nome" :value="old('first_name', $user->first_name)" required />
                    <x-ui.input name="last_name" label="Sobrenome" :value="old('last_name', $user->last_name)" required />
                    <x-ui.input name="phone" label="Telefone" :value="old('phone', $user->phone)" />
                    <x-ui.select name="timezone" label="Timezone">
                        @foreach ($timezones as $timezone)
                            <option value="{{ $timezone }}" @selected(old('timezone', $user->timezone) === $timezone)>{{ $timezone }}</option>
                        @endforeach
                    </x-ui.select>
                    <x-ui.select name="locale" label="Idioma">
                        @foreach ($locales as $value => $label)
                            <option value="{{ $value }}" @selected(old('locale', $user->locale) === $value)>{{ $label }}</option>
                        @endforeach
                    </x-ui.select>
                    <div class="md:col-span-2">
                        <x-ui.button icon="check-circle">Salvar perfil</x-ui.button>
                    </div>
                </form>
            </x-ui.card>

            <x-ui.card title="Segurança da Conta" subtitle="Atualização de senha com invalidação de outras sessões.">
                <form method="POST" action="{{ route('profile.password.update') }}" class="grid gap-4 md:grid-cols-2">
                    @csrf
                    @method('PUT')
                    <x-ui.input name="current_password" type="password" label="Senha atual" required autocomplete="current-password" />
                    <x-ui.input name="password" type="password" label="Nova senha" required autocomplete="new-password" hint="Mínimo de 10 caracteres, letras maiúsculas, minúsculas e números." />
                    <x-ui.input name="password_confirmation" type="password" label="Confirmar nova senha" required autocomplete="new-password" />
                    <div class="md:col-span-2">
                        <x-ui.button variant="dark" icon="shield-check">Atualizar senha</x-ui.button>
                    </div>
                </form>
            </x-ui.card>

            <x-ui.card title="Preparação Enterprise" subtitle="Campos e sinais já prontos para RBAC, 2FA, auditoria e LGPD.">
                <div class="grid gap-3 md:grid-cols-3">
                    <x-dashboard.status-row label="2FA" value="{{ $user->two_factor_enabled ? 'Ativo' : 'Preparado' }}" icon="shield-check" status="neutral" />
                    <x-dashboard.status-row label="Último IP" value="{{ $user->last_login_ip ?? 'N/A' }}" icon="activity" status="info" />
                    <x-dashboard.status-row label="Senha alterada" value="{{ $user->password_changed_at?->format('d/m/Y') ?? 'N/A' }}" icon="check-circle" />
                </div>
            </x-ui.card>
        </div>
    </div>
</x-layouts.app>
