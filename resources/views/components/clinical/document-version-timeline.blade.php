@props(['versions'])
<div class="space-y-3">
    @forelse($versions as $version)
        <div class="rounded-[var(--nc-radius-sm)] border border-[var(--nc-border)] bg-white p-4">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <p class="text-sm font-semibold text-slate-950">Versão {{ $version->version_number }} · {{ $version->original_name }}</p>
                    <p class="mt-1 text-xs text-slate-500">Enviado por {{ $version->uploadedBy?->full_name ?? 'Usuário' }} em {{ $version->uploaded_at?->format('d/m/Y H:i') }}</p>
                    @if($version->notes)<p class="mt-2 text-sm text-slate-600">{{ $version->notes }}</p>@endif
                </div>
                <span class="text-xs font-semibold text-slate-500">{{ $version->file_size_human }}</span>
            </div>
        </div>
    @empty
        <x-ui.empty-state icon="file" title="Sem versões" description="Nenhuma versão documental registrada." />
    @endforelse
</div>
