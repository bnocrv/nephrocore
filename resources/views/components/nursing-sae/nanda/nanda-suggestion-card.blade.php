@props(['suggestion'])
<x-ui.card><div class="flex justify-between"><h3 class="text-sm font-semibold text-slate-950">{{ $suggestion['diagnosis']->title }}</h3><x-nursing-sae.nanda.nanda-confidence-badge :score="$suggestion['score']"/></div><ul class="mt-3 list-disc pl-5 text-sm text-slate-600">@foreach($suggestion['evidence'] as $e)<li>{{ $e }}</li>@endforeach</ul></x-ui.card>
