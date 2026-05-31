@props(['formulas' => []])
<details class="rounded-lg border border-slate-200 bg-slate-50 p-4" data-formula-disclosure>
    <summary class="cursor-pointer text-sm font-semibold text-slate-800">Fórmulas utilizadas</summary>
    <div class="mt-3 space-y-2 text-sm text-slate-600">
        @forelse($formulas as $key => $formula)
            <p><span class="font-semibold text-slate-800">{{ str($key)->headline() }}:</span> {{ $formula }}</p>
        @empty
            <p>Nenhuma fórmula executada por dados insuficientes.</p>
        @endforelse
    </div>
</details>
