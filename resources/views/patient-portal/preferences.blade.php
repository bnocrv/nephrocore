<x-layouts.patient-portal title="Preferências">
    <div class="space-y-6">
        <x-patient-portal.privacy-notice />

        <x-patient-portal.card title="LGPD e preferências">
            <dl class="mb-6 grid gap-3 text-sm md:grid-cols-2">
                <div>
                    <dt class="font-semibold text-slate-500">Termos aceitos</dt>
                    <dd>{{ $account->terms_accepted_at?->format('d/m/Y H:i') ?: 'Pendente' }}</dd>
                </div>
                <div>
                    <dt class="font-semibold text-slate-500">Política de privacidade</dt>
                    <dd>{{ $account->privacy_policy_accepted_at?->format('d/m/Y H:i') ?: 'Pendente' }}</dd>
                </div>
            </dl>

            <form method="POST" action="{{ route('patient-portal.preferences.update') }}" class="space-y-5">
                @csrf
                @method('PUT')

                <div class="grid gap-3 md:grid-cols-2">
                    @foreach ([
                        'email_notifications' => 'Receber avisos por e-mail',
                        'sms_notifications' => 'Receber avisos por SMS',
                        'whatsapp_notifications' => 'Receber avisos por WhatsApp',
                        'share_documents_with_contacts' => 'Autorizar compartilhamento com contatos cadastrados',
                        'allow_satisfaction_surveys' => 'Receber pesquisas de satisfação',
                        'data_correction_requested' => 'Solicitar revisão/correção de dados',
                        'data_export_requested' => 'Solicitar exportação dos meus dados',
                    ] as $key => $label)
                        <label class="flex items-start gap-3 rounded border border-slate-200 bg-white p-3 text-sm text-slate-700">
                            <input type="checkbox" name="{{ $key }}" value="1" class="mt-1 rounded border-slate-300" @checked(old($key, $preferences[$key] ?? false))>
                            <span class="font-semibold">{{ $label }}</span>
                        </label>
                    @endforeach
                </div>

                <x-ui.textarea name="restriction_request_notes" label="Observações de privacidade">{{ old('restriction_request_notes', $preferences['restriction_request_notes'] ?? '') }}</x-ui.textarea>

                @if (! empty($preferences['updated_at']))
                    <p class="text-xs text-slate-500">Última atualização: {{ \Illuminate\Support\Carbon::parse($preferences['updated_at'])->format('d/m/Y H:i') }}</p>
                @endif

                <x-ui.button icon="save">Salvar preferências</x-ui.button>
            </form>
        </x-patient-portal.card>
    </div>
</x-layouts.patient-portal>
