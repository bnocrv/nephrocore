@props(['carePlan'])
<div class="rounded-md bg-emerald-50 p-3 text-sm text-emerald-900"><strong>{{ $carePlan['goal'] ?? 'Meta sugerida' }}</strong><p>{{ $carePlan['expected_outcome'] ?? '' }}</p></div>
