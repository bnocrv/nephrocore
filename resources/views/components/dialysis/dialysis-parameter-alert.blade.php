@props(['prescription'])
@php($alerts = $prescription->metadata['parameter_alerts'] ?? [])
@if($alerts)
    <div class="rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900">
        <p class="font-semibold">Parâmetros fora da faixa operacional básica</p>
        <ul class="mt-1 list-disc pl-5">@foreach($alerts as $alert)<li>{{ $alert }}</li>@endforeach</ul>
    </div>
@endif
