@php($isEdit = $document->exists)
<div class="grid gap-6 lg:grid-cols-[1fr_320px]">
    <div class="space-y-6">
        <x-ui.card title="Identificação" subtitle="Classifique o documento sem expor conteúdo sensível.">
            <div class="grid gap-4 md:grid-cols-2">
                <label class="space-y-2 text-sm font-semibold text-slate-700 md:col-span-2">Título
                    <input name="title" value="{{ old('title', $document->title) }}" required class="w-full rounded-[var(--nc-radius-sm)] border border-[var(--nc-border)] px-3 py-2 text-sm">
                </label>
                <label class="space-y-2 text-sm font-semibold text-slate-700">Categoria
                    <select name="category_id" class="w-full rounded-[var(--nc-radius-sm)] border border-[var(--nc-border)] px-3 py-2 text-sm">
                        <option value="">Sem categoria</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}" @selected((string) old('category_id', $document->category_id) === (string) $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="space-y-2 text-sm font-semibold text-slate-700">Tipo
                    <select name="document_type" required class="w-full rounded-[var(--nc-radius-sm)] border border-[var(--nc-border)] px-3 py-2 text-sm">
                        @foreach($types as $type)
                            <option value="{{ $type->value }}" @selected(old('document_type', $document->document_type ?: 'administrative') === $type->value)>{{ $type->label() }}</option>
                        @endforeach
                    </select>
                </label>
                @if($isEdit)
                    <label class="space-y-2 text-sm font-semibold text-slate-700">Status
                        <select name="status" required class="w-full rounded-[var(--nc-radius-sm)] border border-[var(--nc-border)] px-3 py-2 text-sm">
                            @foreach($statuses as $status)
                                <option value="{{ $status->value }}" @selected(old('status', $document->status) === $status->value)>{{ $status->label() }}</option>
                            @endforeach
                        </select>
                    </label>
                @endif
                <label class="space-y-2 text-sm font-semibold text-slate-700">Confidencialidade
                    <select name="confidentiality_level" required class="w-full rounded-[var(--nc-radius-sm)] border border-[var(--nc-border)] px-3 py-2 text-sm">
                        @foreach($confidentialities as $level)
                            <option value="{{ $level->value }}" @selected(old('confidentiality_level', $document->confidentiality_level ?: 'normal') === $level->value)>{{ $level->label() }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="space-y-2 text-sm font-semibold text-slate-700">Número
                    <input name="document_number" value="{{ old('document_number', $document->document_number) }}" class="w-full rounded-[var(--nc-radius-sm)] border border-[var(--nc-border)] px-3 py-2 text-sm">
                </label>
                <label class="space-y-2 text-sm font-semibold text-slate-700">Emissor
                    <input name="issuer" value="{{ old('issuer', $document->issuer) }}" class="w-full rounded-[var(--nc-radius-sm)] border border-[var(--nc-border)] px-3 py-2 text-sm">
                </label>
                <label class="space-y-2 text-sm font-semibold text-slate-700">Emissão
                    <input type="date" name="issued_at" value="{{ old('issued_at', $document->issued_at?->format('Y-m-d')) }}" class="w-full rounded-[var(--nc-radius-sm)] border border-[var(--nc-border)] px-3 py-2 text-sm">
                </label>
                <label class="space-y-2 text-sm font-semibold text-slate-700">Validade
                    <input type="date" name="expires_at" value="{{ old('expires_at', $document->expires_at?->format('Y-m-d')) }}" class="w-full rounded-[var(--nc-radius-sm)] border border-[var(--nc-border)] px-3 py-2 text-sm">
                </label>
                <label class="space-y-2 text-sm font-semibold text-slate-700 md:col-span-2">Descrição
                    <textarea name="description" rows="4" class="w-full rounded-[var(--nc-radius-sm)] border border-[var(--nc-border)] px-3 py-2 text-sm">{{ old('description', $document->description) }}</textarea>
                </label>
            </div>
        </x-ui.card>

        @unless($isEdit)
            <x-ui.card title="Arquivo" subtitle="Upload privado com limite de 10MB.">
                <input type="file" name="file" required accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx" class="block w-full rounded-[var(--nc-radius-sm)] border border-dashed border-[var(--nc-border)] bg-slate-50 p-4 text-sm">
                <textarea name="version_notes" rows="3" placeholder="Observações da versão" class="mt-4 w-full rounded-[var(--nc-radius-sm)] border border-[var(--nc-border)] px-3 py-2 text-sm">{{ old('version_notes') }}</textarea>
            </x-ui.card>
        @endunless
    </div>
    <aside class="space-y-4">
        <x-ui.card title="Paciente" subtitle="{{ $patient->registration_number }}">
            <p class="text-sm font-semibold text-slate-950">{{ $patient->display_name }}</p>
            <p class="mt-1 text-xs text-slate-500">{{ $patient->unit?->name }}</p>
        </x-ui.card>
        <x-ui.alert type="info" title="Storage privado">
            Documentos são gravados em <span class="font-semibold">storage/app/private/patient-documents</span> e só saem por download autorizado.
        </x-ui.alert>
    </aside>
</div>
