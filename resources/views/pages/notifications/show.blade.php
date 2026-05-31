@php($data = $notification->data)

<x-layouts.app title="Detalhe da Notificação" active="notifications" :breadcrumbs="[['label' => 'Notificações', 'href' => route('notifications.index')], ['label' => 'Detalhe']]">
    <div class="grid gap-6 xl:grid-cols-[1fr_360px]">
        <x-ui.card :title="$data['title'] ?? 'Notificação'" subtitle="Registro interno com contexto auditável.">
            <div class="space-y-5">
                <div class="flex flex-wrap gap-2">
                    <x-notifications.notification-category-badge :category="$data['category'] ?? 'system'" />
                    <x-notifications.notification-severity-badge :severity="$data['severity'] ?? 'info'" />
                    <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700">{{ $notification->read_at ? 'Lida' : 'Não lida' }}</span>
                </div>
                <p class="text-base leading-7 text-slate-700">{{ $data['message'] ?? '' }}</p>
                @if (! empty($data['action_url']))
                    <a href="{{ $data['action_url'] }}" class="inline-flex items-center rounded-[var(--nc-radius-sm)] bg-slate-950 px-4 py-2.5 text-sm font-bold text-white hover:bg-slate-800">
                        {{ $data['action_label'] ?? 'Abrir ação relacionada' }}
                    </a>
                @endif
            </div>
        </x-ui.card>

        <x-ui.card title="Contexto" subtitle="Dados não sensíveis associados.">
            <dl class="space-y-4 text-sm">
                <div>
                    <dt class="font-bold text-slate-500">Criada em</dt>
                    <dd class="mt-1 text-slate-900">{{ $notification->created_at?->format('d/m/Y H:i') }}</dd>
                </div>
                <div>
                    <dt class="font-bold text-slate-500">Lida em</dt>
                    <dd class="mt-1 text-slate-900">{{ $notification->read_at?->format('d/m/Y H:i') ?? 'Ainda não lida' }}</dd>
                </div>
                <div>
                    <dt class="font-bold text-slate-500">Unidade</dt>
                    <dd class="mt-1 text-slate-900">{{ $unit?->name ?? 'Sem escopo de unidade' }}</dd>
                </div>
            </dl>

            @if (! empty($data['metadata']))
                <div class="mt-5 rounded-[var(--nc-radius-sm)] bg-slate-50 p-3">
                    <p class="mb-2 text-xs font-bold uppercase tracking-wide text-slate-500">Metadata</p>
                    <pre class="overflow-auto text-xs leading-5 text-slate-700">{{ json_encode($data['metadata'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                </div>
            @endif
        </x-ui.card>
    </div>
</x-layouts.app>
