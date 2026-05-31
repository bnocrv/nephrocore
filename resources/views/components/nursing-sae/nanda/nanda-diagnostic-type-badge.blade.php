@props(['type'])
<span class="inline-flex rounded-full bg-sky-100 px-2 py-1 text-xs font-semibold text-sky-800">{{ \App\Modules\NursingSAE\NANDA\Enums\NandaDiagnosticType::tryFrom((string)$type)?->label() ?? 'NANDA' }}</span>
