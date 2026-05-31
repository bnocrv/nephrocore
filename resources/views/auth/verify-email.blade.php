<x-layouts.auth title="Verificação de e-mail" subtitle="Confirme seu e-mail corporativo para reforçar a segurança da conta.">
    <div class="space-y-5">
        <x-ui.alert type="info">Fluxo preparado para envio transacional de verificação de e-mail.</x-ui.alert>
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <x-ui.button class="w-full" icon="check-circle">Reenviar verificação</x-ui.button>
        </form>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <x-ui.button variant="secondary" class="w-full">Sair</x-ui.button>
        </form>
    </div>
</x-layouts.auth>
