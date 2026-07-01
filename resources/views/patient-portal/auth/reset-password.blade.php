<x-layouts.patient-portal title="Redefinir senha">
    <div class="mx-auto max-w-md py-10">
        <x-patient-portal.card title="Redefinir senha" subtitle="Crie uma senha forte para retomar seu acesso ao portal.">
            <form method="POST" action="{{ route('patient-portal.password.update') }}" class="space-y-4">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">
                <x-ui.input type="email" name="email" label="Email" :value="old('email')" required autocomplete="email" autofocus />
                <x-ui.input type="password" name="password" label="Nova senha" required autocomplete="new-password" />
                <x-ui.input type="password" name="password_confirmation" label="Confirmar senha" required autocomplete="new-password" />
                <x-ui.button class="w-full">Redefinir senha</x-ui.button>
                <a href="{{ route('patient-portal.login') }}" class="block text-center text-sm font-semibold text-slate-600">Voltar para o acesso</a>
            </form>
        </x-patient-portal.card>
    </div>
</x-layouts.patient-portal>
