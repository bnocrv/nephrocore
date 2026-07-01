<x-layouts.auth title="Acesso ao NephroCore" subtitle="Entre com suas credenciais para acessar o painel enterprise.">
    <form method="POST" action="{{ route('login.store') }}" class="space-y-5">
        @csrf

        <x-ui.input name="email" type="email" label="E-mail corporativo" :value="old('email')" placeholder="voce@clinica.com.br" required autofocus autocomplete="username" />
        <x-ui.input name="password" type="password" label="Senha" required autocomplete="current-password" />

        <div class="flex items-center justify-between gap-4">
            <label class="inline-flex items-center gap-2 text-sm font-medium text-slate-600">
                <input name="remember" type="checkbox" value="1" class="rounded border-slate-300 text-blue-700 focus:ring-blue-500">
                Manter conectado
            </label>
            <a href="{{ route('password.request') }}" class="text-sm font-semibold text-blue-700 hover:text-blue-900">Recuperar senha</a>
        </div>

        <x-ui.button class="w-full" icon="shield-check">Entrar com segurança</x-ui.button>
    </form>
</x-layouts.auth>
