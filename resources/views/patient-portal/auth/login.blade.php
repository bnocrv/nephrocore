<x-layouts.patient-portal title="Acesso do Paciente">
    <div class="mx-auto max-w-md py-10">
        <x-patient-portal.card title="Acesso do paciente" subtitle="Entre para acompanhar informações liberadas pela sua clínica.">
            <form method="POST" action="{{ route('patient-portal.login.store') }}" class="space-y-4">@csrf
                <x-ui.input type="email" name="email" label="Email" required autofocus />
                <x-ui.input type="password" name="password" label="Senha" required />
                <label class="flex items-center gap-2 text-sm text-slate-600"><input type="checkbox" name="remember" value="1" class="rounded border-slate-300"> Manter conectado</label>
                <x-ui.button class="w-full">Entrar no portal</x-ui.button>
                <a href="{{ route('patient-portal.password.request') }}" class="block text-center text-sm font-semibold text-slate-600">Esqueci minha senha</a>
            </form>
        </x-patient-portal.card>
    </div>
</x-layouts.patient-portal>
