@props(['old' => [], 'new' => []])

@php
    $keys = collect(array_keys($old ?? []))->merge(array_keys($new ?? []))->unique()->values();
@endphp

<div class="overflow-hidden rounded-[var(--nc-radius-sm)] border border-slate-200">
    <table class="min-w-full divide-y divide-slate-200 text-sm">
        <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-500">
            <tr>
                <th class="px-4 py-3">Campo</th>
                <th class="px-4 py-3">Antes</th>
                <th class="px-4 py-3">Depois</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100 bg-white">
            @forelse ($keys as $key)
                <tr>
                    <td class="px-4 py-3 font-semibold text-slate-700">{{ $key }}</td>
                    <td class="px-4 py-3 text-slate-500">{{ is_scalar($old[$key] ?? null) ? ($old[$key] ?? 'null') : json_encode($old[$key] ?? null) }}</td>
                    <td class="px-4 py-3 text-slate-900">{{ is_scalar($new[$key] ?? null) ? ($new[$key] ?? 'null') : json_encode($new[$key] ?? null) }}</td>
                </tr>
            @empty
                <tr><td colspan="3" class="px-4 py-8 text-center text-sm text-slate-500">Sem diferenças estruturadas.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
