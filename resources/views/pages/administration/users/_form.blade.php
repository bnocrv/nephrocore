@php
    $currentRole = old('role', $user?->roles->first()?->name ?? $user?->role);
@endphp

<div class="grid gap-6 xl:grid-cols-[1fr_360px]">
    <x-ui.card title="Identidade e acesso" subtitle="Dados essenciais da conta corporativa e perfil RBAC.">
        <div class="grid gap-4 md:grid-cols-2">
            <x-ui.input name="first_name" label="Nome" :value="$user?->first_name" />
            <x-ui.input name="last_name" label="Sobrenome" :value="$user?->last_name" />
            <x-ui.input name="email" type="email" label="E-mail institucional" :value="$user?->email" />
            <x-ui.input name="phone" label="Telefone" :value="$user?->phone" />
            <x-ui.input name="document" label="Documento profissional" :value="$user?->document" />
            <x-ui.select name="role" label="Perfil de acesso">
                @foreach ($roles as $role)
                    <option value="{{ $role->slug }}" @selected($currentRole === $role->slug)>{{ $role->display_name }}</option>
                @endforeach
            </x-ui.select>
            <x-ui.select name="timezone" label="Timezone">
                <option value="America/Sao_Paulo" @selected(old('timezone', $user?->timezone ?? 'America/Sao_Paulo') === 'America/Sao_Paulo')>America/Sao_Paulo</option>
                <option value="UTC" @selected(old('timezone', $user?->timezone) === 'UTC')>UTC</option>
            </x-ui.select>
            <x-ui.select name="locale" label="Idioma">
                <option value="pt_BR" @selected(old('locale', $user?->locale ?? 'pt_BR') === 'pt_BR')>Portugues (Brasil)</option>
                <option value="en" @selected(old('locale', $user?->locale) === 'en')>English</option>
            </x-ui.select>
        </div>
    </x-ui.card>

    <div class="space-y-6">
        <x-ui.card title="Segurança" subtitle="Senha inicial ou reset controlado.">
            <div class="space-y-4">
                <x-ui.input name="password" type="password" label="{{ $user ? 'Nova senha' : 'Senha inicial' }}" hint="{{ $user ? 'Preencha apenas se quiser redefinir.' : 'Minimo 10 caracteres, letras, numeros e simbolos.' }}" />
                <x-ui.input name="password_confirmation" type="password" label="Confirmar senha" />
            </div>
        </x-ui.card>

        <x-ui.card title="Estado da conta" subtitle="Controles de sessao e obrigatoriedade de troca de senha.">
            <div class="space-y-3">
                <label class="flex items-start gap-3 rounded-[var(--nc-radius-sm)] border border-slate-200 bg-slate-50 p-3">
                    <input type="checkbox" name="is_active" value="1" class="mt-1 rounded border-slate-300 text-[var(--nc-primary)]" @checked(old('is_active', $user?->active_for_auth ?? true))>
                    <span>
                        <span class="block text-sm font-semibold text-slate-900">Conta ativa</span>
                        <span class="text-xs text-slate-500">Usuarios inativos nao acessam o painel e tem sessoes invalidadas.</span>
                    </span>
                </label>
                <label class="flex items-start gap-3 rounded-[var(--nc-radius-sm)] border border-slate-200 bg-slate-50 p-3">
                    <input type="checkbox" name="must_change_password" value="1" class="mt-1 rounded border-slate-300 text-[var(--nc-primary)]" @checked(old('must_change_password', $user?->must_change_password ?? true))>
                    <span>
                        <span class="block text-sm font-semibold text-slate-900">Exigir troca de senha</span>
                        <span class="text-xs text-slate-500">Recomendado para contas criadas ou senhas redefinidas.</span>
                    </span>
                </label>
            </div>
        </x-ui.card>
    </div>
</div>

<div class="mt-6 flex flex-wrap justify-end gap-3">
    <x-ui.button href="{{ route('administration.users.index') }}" variant="secondary">Cancelar</x-ui.button>
    <x-ui.button icon="save">{{ $submitLabel }}</x-ui.button>
</div>
