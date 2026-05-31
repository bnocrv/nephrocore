<x-layouts.auth title="Definir nova senha" subtitle="Crie uma senha forte para proteger o acesso ao NephroCore.">
    <form method="POST" action="{{ route('password.store') }}" class="space-y-5">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <x-ui.input name="email" type="email" label="E-mail" :value="old('email', request('email'))" required autocomplete="username" />
        <x-ui.input name="password" type="password" label="Nova senha" required autocomplete="new-password" hint="Use no mínimo 10 caracteres com letras maiúsculas, minúsculas e números." />
        <x-ui.input name="password_confirmation" type="password" label="Confirmar nova senha" required autocomplete="new-password" />
        <x-ui.button class="w-full" icon="shield-check">Salvar nova senha</x-ui.button>
    </form>
</x-layouts.auth>
