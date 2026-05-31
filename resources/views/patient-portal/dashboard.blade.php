<x-layouts.patient-portal title="Início">
    <div class="space-y-6">
        <x-patient-portal.privacy-notice />
        <div class="grid gap-4 lg:grid-cols-[1fr_320px]">
            <x-patient-portal.card title="Olá, {{ $data['patient']->display_name }}" subtitle="Resumo permitido do seu acompanhamento.">
                <div class="grid gap-3 sm:grid-cols-3">
                    <div class="rounded-[var(--nc-radius-sm)] bg-slate-50 p-4"><p class="text-xs text-slate-500">Cadastro</p><p class="font-semibold">{{ $data['patient']->statusLabel() }}</p></div>
                    <div class="rounded-[var(--nc-radius-sm)] bg-slate-50 p-4"><p class="text-xs text-slate-500">Documentos</p><p class="font-semibold">{{ $data['documentCount'] }} liberados</p></div>
                    <div class="rounded-[var(--nc-radius-sm)] bg-slate-50 p-4"><p class="text-xs text-slate-500">Convênio</p><p class="font-semibold">{{ $data['insurance']?->provider?->name ?? 'Não informado' }}</p></div>
                </div>
            </x-patient-portal.card>
            <x-patient-portal.card title="Avisos">@foreach($data['notices'] as $notice)<p class="text-sm leading-6 text-slate-600"><strong>{{ $notice['title'] }}:</strong> {{ $notice['message'] }}</p>@endforeach</x-patient-portal.card>
        </div>
        <div class="grid gap-4 lg:grid-cols-3">
            <x-patient-portal.card title="Documentos recentes">@forelse($data['documents'] as $document)<x-patient-portal.document-card :document="$document" />@empty<p class="text-sm text-slate-500">Nenhum documento liberado.</p>@endforelse</x-patient-portal.card>
            <x-patient-portal.card title="Histórico liberado">@forelse($data['timeline'] as $event)<x-patient-portal.timeline-item :event="$event" />@empty<p class="text-sm text-slate-500">Nenhum evento liberado.</p>@endforelse</x-patient-portal.card>
            <x-patient-portal.card title="Resumo clínico permitido"><p class="text-sm text-slate-600">Alertas exibidos aqui são somente os liberados para acompanhamento geral.</p><div class="mt-3 text-sm">Condições ativas: {{ $data['clinicalProfile']['metrics']['conditions'] ?? 0 }}<br>Alergias ativas: {{ $data['clinicalProfile']['metrics']['allergies'] ?? 0 }}</div></x-patient-portal.card>
        </div>
    </div>
</x-layouts.patient-portal>
