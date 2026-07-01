<x-layouts.patient-portal title="Recuperar acesso">
    <div class="mx-auto max-w-md py-10">
        <x-patient-portal.card title="Recuperar acesso" subtitle="Informe o e-mail cadastrado para receber as instruções de redefinição.">
            <form method="POST" action="{{ route('patient-portal.password.email') }}" class="space-y-4">
                @csrf
                <x-ui.input type="email" name="email" label="Email" :value="old('email')" required autocomplete="email" autofocus />
                <x-ui.button class="w-full">Enviar instruções</x-ui.button>
                <a href="{{ route('patient-portal.login') }}" class="block text-center text-sm font-semibold text-slate-600">Voltar para o acesso</a>
            </form>
        </x-patient-portal.card>
    </div>
</x-layouts.patient-portal>
