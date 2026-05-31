<x-layouts.app title="Detalhe de Auditoria" active="compliance" :breadcrumbs="[['label' => 'Compliance', 'url' => route('compliance.index')], ['label' => 'Audit Logs', 'url' => route('compliance.audit-logs.index')], ['label' => $auditLog->uuid]]">
    <div class="space-y-6">
        <x-ui.card title="{{ $auditLog->description }}" subtitle="{{ $auditLog->event }}">
            <div class="grid gap-4 md:grid-cols-4">
                <div><p class="text-xs font-semibold uppercase text-slate-500">Usuário</p><p class="mt-1 font-semibold text-slate-950">{{ $auditLog->user?->email ?? 'Sistema' }}</p></div>
                <div><p class="text-xs font-semibold uppercase text-slate-500">Módulo/Ação</p><p class="mt-1 font-semibold text-slate-950">{{ $auditLog->module }} · {{ $auditLog->action }}</p></div>
                <div><p class="text-xs font-semibold uppercase text-slate-500">Severidade</p><p class="mt-1"><x-audit.severity-badge :severity="$auditLog->severity" /></p></div>
                <div><p class="text-xs font-semibold uppercase text-slate-500">Status</p><p class="mt-1"><x-audit.status-badge :status="$auditLog->status" /></p></div>
                <div><p class="text-xs font-semibold uppercase text-slate-500">IP</p><p class="mt-1 font-semibold text-slate-950">{{ $auditLog->ip_address ?: '-' }}</p></div>
                <div><p class="text-xs font-semibold uppercase text-slate-500">Método</p><p class="mt-1 font-semibold text-slate-950">{{ $auditLog->method ?: '-' }}</p></div>
                <div><p class="text-xs font-semibold uppercase text-slate-500">Sessão</p><p class="mt-1 font-semibold text-slate-950">{{ $auditLog->session_id ?: '-' }}</p></div>
                <div><p class="text-xs font-semibold uppercase text-slate-500">Data</p><p class="mt-1 font-semibold text-slate-950">{{ $auditLog->occurred_at?->format('d/m/Y H:i:s') }}</p></div>
            </div>
            <div class="mt-5 rounded-[var(--nc-radius-sm)] bg-slate-50 p-4">
                <p class="text-xs font-semibold uppercase text-slate-500">URL</p>
                <p class="mt-1 break-all text-sm text-slate-700">{{ $auditLog->url ?: '-' }}</p>
                <p class="mt-3 text-xs font-semibold uppercase text-slate-500">User agent</p>
                <p class="mt-1 break-all text-sm text-slate-700">{{ $auditLog->user_agent ?: '-' }}</p>
            </div>
        </x-ui.card>

        <x-ui.card title="Antes e Depois" subtitle="Comparação sanitizada para investigação.">
            <x-audit.change-diff :old="$auditLog->old_values ?? []" :new="$auditLog->new_values ?? []" />
        </x-ui.card>

        <div class="grid gap-6 xl:grid-cols-2">
            <x-ui.card title="Metadata">
                <x-audit.metadata-viewer :data="$auditLog->metadata ?? []" />
            </x-ui.card>
            <x-ui.card title="Valores brutos sanitizados">
                <x-audit.metadata-viewer :data="['old_values' => $auditLog->old_values, 'new_values' => $auditLog->new_values]" />
            </x-ui.card>
        </div>
    </div>
</x-layouts.app>
