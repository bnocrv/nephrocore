<x-layouts.auth title="Troca obrigatória de senha" subtitle="Atualize sua senha antes de continuar para o painel.">
    <form method="POST" action="{{ route('password.force.update') }}" class="space-y-5">
        @csrf
        @method('PUT')
        <x-ui.input name="current_password" type="password" label="Senha atual" required autocomplete="current-password" />
        <x-ui.input name="password" type="password" label="Nova senha" required autocomplete="new-password" hint="A senha precisa seguir o padrão mínimo de segurança enterprise." />
        <x-ui.input name="password_confirmation" type="password" label="Confirmar nova senha" required autocomplete="new-password" />
        <x-ui.button class="w-full" icon="shield-check">Atualizar senha</x-ui.button>
    </form>
</x-layouts.auth>
