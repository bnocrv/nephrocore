<x-layouts.auth title="Recuperar senha" subtitle="Informe seu e-mail para receber o link seguro de redefinição.">
    <form method="POST" action="{{ route('password.email') }}" class="space-y-5">
        @csrf
        <x-ui.input name="email" type="email" label="E-mail cadastrado" :value="old('email')" required autofocus autocomplete="username" />
        <x-ui.button class="w-full" icon="check-circle">Enviar link seguro</x-ui.button>
        <a href="{{ route('login') }}" class="block text-center text-sm font-semibold text-slate-600 hover:text-slate-950">Voltar ao login</a>
    </form>
</x-layouts.auth>
