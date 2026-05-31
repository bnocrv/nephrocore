@props(['prescription'])
<div class="rounded-lg border border-slate-200 bg-white p-4"><h3 class="text-sm font-semibold text-slate-950">{{ $prescription->intervention }}</h3><p class="mt-1 text-sm text-slate-600">{{ $prescription->frequency }} · {{ $prescription->instructions }}</p><p class="mt-2 text-xs text-slate-500">Checagem: {{ $prescription->last_check_status }}</p>{{ $slot }}</div>
