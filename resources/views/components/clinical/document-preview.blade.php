@props(['document'])
@php($version = $document->currentVersion)
<div class="rounded-[var(--nc-radius-sm)] border border-[var(--nc-border)] bg-slate-50 p-6">
    @if($version && str_contains($version->mime_type, 'pdf'))
        <div class="flex items-center gap-3">
            <x-ui.icon name="file-text" size="28" class="text-red-600" />
            <div>
                <p class="font-semibold text-slate-950">PDF armazenado em área privada</p>
                <p class="text-sm text-slate-500">Use download autorizado para visualizar o arquivo.</p>
            </div>
        </div>
    @elseif($version && str_starts_with($version->mime_type, 'image/'))
        <div class="flex items-center gap-3">
            <x-ui.icon name="image" size="28" class="text-blue-600" />
            <div>
                <p class="font-semibold text-slate-950">Imagem protegida</p>
                <p class="text-sm text-slate-500">Pré-visualização direta bloqueada para preservar storage privado.</p>
            </div>
        </div>
    @else
        <div class="flex items-center gap-3">
            <x-ui.icon name="file-lock" size="28" class="text-slate-600" />
            <div>
                <p class="font-semibold text-slate-950">Documento protegido</p>
                <p class="text-sm text-slate-500">Arquivo disponível apenas por download autenticado.</p>
            </div>
        </div>
    @endif
</div>
