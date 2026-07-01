<x-layouts.app title="Documentos do Paciente" active="clinical" :breadcrumbs="[['label' => 'Pacientes', 'href' => route('clinical.patients.index')], ['label' => $patient->display_name, 'href' => route('clinical.patients.show', $patient)], ['label' => 'Documentos']]">
    <div class="space-y-6">
        <x-ui.page-intro eyebrow="Prontuário documental" title="Documentos de {{ $patient->display_name }}" description="Gestão documental privada, versionada, auditável e preparada para assinatura digital." icon="files">
            @can('create', [\App\Modules\Clinical\Models\PatientDocument::class, $patient])
                <x-ui.button :href="route('clinical.patients.documents.create', $patient)" icon="upload">Adicionar documento</x-ui.button>
            @endcan
        </x-ui.page-intro>

        <div class="grid gap-4 md:grid-cols-4">
            <x-clinical.patient-metric-card label="Total" :value="$metrics['total']" icon="files" />
            <x-clinical.patient-metric-card label="Pendentes" :value="$metrics['pending']" icon="clock" />
            <x-clinical.patient-metric-card label="Vencidos" :value="$metrics['expired']" icon="alert-triangle" />
            <x-clinical.patient-metric-card label="Aprovados" :value="$metrics['approved']" icon="check-circle" />
        </div>

        <x-ui.card>
            <form method="GET" class="grid gap-3 lg:grid-cols-[1fr_220px_180px_180px_auto]">
                <input name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Buscar por título, número ou emissor" class="rounded-[var(--nc-radius-sm)] border border-[var(--nc-border)] px-3 py-2 text-sm">
                <select name="category_id" class="rounded-[var(--nc-radius-sm)] border border-[var(--nc-border)] px-3 py-2 text-sm">
                    <option value="">Todas categorias</option>
                    @foreach($categories as $category)<option value="{{ $category->id }}" @selected(($filters['category_id'] ?? '') == $category->id)>{{ $category->name }}</option>@endforeach
                </select>
                <select name="status" class="rounded-[var(--nc-radius-sm)] border border-[var(--nc-border)] px-3 py-2 text-sm">
                    <option value="">Todos status</option>
                    @foreach($statuses as $status)<option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>{{ $status->label() }}</option>@endforeach
                </select>
                <select name="confidentiality_level" class="rounded-[var(--nc-radius-sm)] border border-[var(--nc-border)] px-3 py-2 text-sm">
                    <option value="">Confidencialidade</option>
                    @foreach($confidentialities as $level)<option value="{{ $level->value }}" @selected(($filters['confidentiality_level'] ?? '') === $level->value)>{{ $level->label() }}</option>@endforeach
                </select>
                <x-ui.button icon="search">Filtrar</x-ui.button>
            </form>
        </x-ui.card>

        <x-ui.card padding="p-0">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-sm">
                    <thead>
                        <tr>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-slate-500">Documento</th>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-slate-500">Categoria</th>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-slate-500">Status</th>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-slate-500">Validade</th>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-slate-500">Versão</th>
                            <th class="px-5 py-3 text-right text-xs font-semibold uppercase text-slate-500">Ações</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($documents as $document)
                            <tr class="hover:bg-blue-50/40">
                                <td class="px-5 py-4"><p class="font-semibold text-slate-950">{{ $document->title }}</p><p class="mt-1 text-xs text-slate-500">{{ $document->typeLabel() }}</p></td>
                                <td class="px-5 py-4 text-slate-600">{{ $document->category?->name ?? 'Sem categoria' }}</td>
                                <td class="px-5 py-4"><div class="flex flex-wrap gap-2"><x-clinical.document-status-badge :status="$document->status" /><x-clinical.document-confidentiality-badge :level="$document->confidentiality_level" /></div></td>
                                <td class="px-5 py-4 {{ $document->is_expired ? 'font-semibold text-red-700' : 'text-slate-600' }}">{{ $document->expires_at?->format('d/m/Y') ?? 'Sem validade' }}</td>
                                <td class="px-5 py-4 text-slate-600">v{{ $document->currentVersion?->version_number ?? '-' }}</td>
                                <td class="px-5 py-4 text-right"><x-ui.button size="sm" variant="secondary" :href="route('clinical.patients.documents.show', [$patient, $document])" icon="file-text">Abrir</x-ui.button></td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-5 py-10"><x-ui.empty-state icon="files" title="Nenhum documento" description="Envie o primeiro documento seguro deste paciente." /></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-ui.card>

        {{ $documents->links() }}
    </div>
</x-layouts.app>
