<x-layouts.auth title="Confirmar senha" subtitle="Confirme sua senha antes de acessar uma área sensível.">
    <form method="POST" action="{{ route('password.confirm.store') }}" class="space-y-5">
        @csrf
        <x-ui.input name="password" type="password" label="Senha atual" required autocomplete="current-password" />
        <x-ui.button class="w-full" icon="shield-check">Confirmar identidade</x-ui.button>
    </form>
</x-layouts.auth>
