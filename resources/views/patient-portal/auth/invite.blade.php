<x-layouts.patient-portal title="Ativar acesso">
    <div class="mx-auto max-w-md py-10">
        <x-patient-portal.card title="Ativar portal" subtitle="{{ $account->patient?->display_name }}">
            <form method="POST" action="{{ route('patient-portal.invite.accept', $token) }}" class="space-y-4">@csrf
                <x-ui.input type="password" name="password" label="Senha" required />
                <x-ui.input type="password" name="password_confirmation" label="Confirmar senha" required />
                <label class="flex gap-3 text-sm text-slate-700"><input type="checkbox" name="terms" value="1" class="mt-1 rounded border-slate-300"> Aceito os termos de uso do portal.</label>
                <label class="flex gap-3 text-sm text-slate-700"><input type="checkbox" name="privacy" value="1" class="mt-1 rounded border-slate-300"> Aceito a política de privacidade.</label>
                <x-ui.button class="w-full">Ativar acesso</x-ui.button>
            </form>
        </x-patient-portal.card>
    </div>
</x-layouts.patient-portal>
