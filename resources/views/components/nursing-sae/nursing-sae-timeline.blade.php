@props(['record'])
<div class="grid gap-2 md:grid-cols-7 text-xs font-semibold text-center">@foreach(['Histórico','Diagnóstico','Plano','Prescrição','Implementação','Evolução','Avaliação'] as $step)<div class="rounded-md bg-cyan-50 px-2 py-2 text-cyan-900">{{ $step }}</div>@endforeach</div>
