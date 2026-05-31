<x-layouts.app title="Documento do paciente" active="clinical" :breadcrumbs="[['label' => 'Pacientes', 'href' => route('clinical.patients.index')], ['label' => $patient->display_name, 'href' => route('clinical.patients.show', $patient)], ['label' => 'Documentos', 'href' => route('clinical.patients.documents.index', $patient)], ['label' => $document->title]]">
    <div class="grid gap-6 xl:grid-cols-[1fr_360px]">
        <div class="space-y-6">
            <x-ui.card>
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <h1 class="text-xl font-semibold text-slate-950">{{ $document->title }}</h1>
                        <p class="mt-1 text-sm text-slate-500">{{ $document->category?->name ?? $document->typeLabel() }}</p>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <x-clinical.document-status-badge :status="$document->status" />
                        <x-clinical.document-confidentiality-badge :level="$document->confidentiality_level" />
                    </div>
                </div>
            </x-ui.card>

            <x-clinical.document-preview :document="$document" />

            <x-ui.card title="Metadados" subtitle="Dados estruturados sem conteúdo do arquivo.">
                <dl class="grid gap-4 md:grid-cols-2 text-sm">
                    <div><dt class="text-slate-500">Tipo</dt><dd class="font-semibold text-slate-950">{{ $document->typeLabel() }}</dd></div>
                    <div><dt class="text-slate-500">Número</dt><dd class="font-semibold text-slate-950">{{ $document->document_number ?: '-' }}</dd></div>
                    <div><dt class="text-slate-500">Emissor</dt><dd class="font-semibold text-slate-950">{{ $document->issuer ?: '-' }}</dd></div>
                    <div><dt class="text-slate-500">Validade</dt><dd class="font-semibold {{ $document->is_expired ? 'text-red-700' : 'text-slate-950' }}">{{ $document->expires_at?->format('d/m/Y') ?? 'Sem validade' }}</dd></div>
                    <div><dt class="text-slate-500">Arquivo atual</dt><dd class="font-semibold text-slate-950">{{ $document->currentVersion?->original_name ?: '-' }}</dd></div>
                    <div><dt class="text-slate-500">Tamanho</dt><dd class="font-semibold text-slate-950">{{ $document->currentVersion?->file_size_human ?: '-' }}</dd></div>
                </dl>
                @if($document->description)<p class="mt-5 whitespace-pre-line text-sm leading-7 text-slate-700">{{ $document->description }}</p>@endif
            </x-ui.card>

            <x-ui.card title="Histórico de versões" subtitle="Rastreabilidade documental preservada.">
                <x-clinical.document-version-timeline :versions="$document->versions" />
            </x-ui.card>
        </div>

        <aside class="space-y-6">
            <x-ui.card title="Ações seguras">
                <div class="space-y-3">
                    @can('download', $document)
                        <x-ui.button class="w-full" :href="route('clinical.patients.documents.download', [$patient, $document])" icon="download">Download autorizado</x-ui.button>
                    @endcan
                    @can('update', $document)
                        <x-ui.button class="w-full" variant="secondary" :href="route('clinical.patients.documents.edit', [$patient, $document])" icon="pencil">Editar metadados</x-ui.button>
                        <form method="POST" action="{{ route('clinical.patients.documents.versions.store', [$patient, $document]) }}" enctype="multipart/form-data" class="space-y-3 rounded-[var(--nc-radius-sm)] border border-[var(--nc-border)] p-3">
                            @csrf
                            <input type="file" name="file" required class="block w-full text-xs">
                            <textarea name="notes" rows="2" placeholder="Notas da versão" class="w-full rounded-[var(--nc-radius-sm)] border border-[var(--nc-border)] px-3 py-2 text-xs"></textarea>
                            <x-ui.button size="sm" variant="secondary" icon="upload">Nova versão</x-ui.button>
                        </form>
                    @endcan
                    @can('approve', $document)
                        <form method="POST" action="{{ route('clinical.patients.documents.approve', [$patient, $document]) }}">@csrf @method('PATCH')<x-ui.button class="w-full" variant="secondary" icon="check">Aprovar</x-ui.button></form>
                    @endcan
                    @can('reject', $document)
                        <form method="POST" action="{{ route('clinical.patients.documents.reject', [$patient, $document]) }}" class="space-y-2">@csrf @method('PATCH')<textarea name="rejection_reason" required rows="2" placeholder="Motivo da rejeição" class="w-full rounded-[var(--nc-radius-sm)] border border-[var(--nc-border)] px-3 py-2 text-xs"></textarea><x-ui.button class="w-full" variant="danger" icon="x">Rejeitar</x-ui.button></form>
                    @endcan
                    @can('archive', $document)
                        <form method="POST" action="{{ route('clinical.patients.documents.archive', [$patient, $document]) }}">@csrf @method('PATCH')<x-ui.button class="w-full" variant="ghost" icon="archive">Arquivar</x-ui.button></form>
                    @endcan
                </div>
            </x-ui.card>

            <x-ui.card title="Aprovação">
                <p class="text-sm text-slate-600">Aprovado por: <span class="font-semibold">{{ $document->approvedBy?->full_name ?? '-' }}</span></p>
                <p class="mt-2 text-sm text-slate-600">Rejeitado por: <span class="font-semibold">{{ $document->rejectedBy?->full_name ?? '-' }}</span></p>
                @if($document->rejection_reason)<p class="mt-3 text-sm text-red-700">{{ $document->rejection_reason }}</p>@endif
            </x-ui.card>
        </aside>
    </div>
</x-layouts.app>
