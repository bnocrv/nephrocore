@props(['category' => null])
<span {{ $attributes->merge(['class' => 'inline-flex items-center rounded-full bg-emerald-50 px-2 py-1 text-xs font-semibold text-emerald-800']) }}>
    {{ \App\Modules\ClinicalProtocols\Enums\ClinicalProtocolCategory::tryFrom((string) $category)?->label() ?? 'Protocolo' }}
</span>
