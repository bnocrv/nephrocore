@props(['impact'])
<div {{ $attributes->merge(['class' => 'grid gap-3 sm:grid-cols-4']) }}>
    @foreach([['Afetado', $impact['affected_quantity'] ?? 0], ['Localizado', $impact['located_quantity'] ?? 0], ['Consumido', $impact['consumed_quantity'] ?? 0], ['Pacientes', $impact['patients_count'] ?? 0]] as [$label, $value])
        <div class="rounded-[var(--nc-radius-sm)] border border-slate-200 bg-white p-3"><p class="text-xs text-slate-500">{{ $label }}</p><p class="text-lg font-bold text-slate-950">{{ $value }}</p></div>
    @endforeach
</div>
