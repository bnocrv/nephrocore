@props(['indicator' => null])
@php($complete = $indicator && $indicator->pre_bun_mg_dl && $indicator->post_bun_mg_dl)
<span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold {{ $complete ? 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200' : 'bg-amber-50 text-amber-700 ring-1 ring-amber-200' }}">
    {{ $complete ? 'Laboratório informado' : 'Laboratório pendente' }}
</span>
