@props(['result' => null])
@if($result)
    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="flex items-center justify-between">
            <h2 class="text-lg font-semibold text-slate-900">Resultado do motor</h2>
            <span class="rounded-full px-3 py-1 text-sm font-semibold {{ $result['blocked'] ? 'bg-red-100 text-red-700' : 'bg-emerald-100 text-emerald-700' }}">{{ $result['status']->label() }}</span>
        </div>
        <div class="mt-4 grid gap-3 md:grid-cols-3">
            <div class="rounded-xl bg-slate-50 p-3"><strong>{{ count($result['conflicts']) }}</strong><span class="ml-1 text-sm text-slate-600">conflitos</span></div>
            <div class="rounded-xl bg-slate-50 p-3"><strong>{{ count($result['suggestions']) }}</strong><span class="ml-1 text-sm text-slate-600">sugestões</span></div>
            <div class="rounded-xl bg-slate-50 p-3"><strong>{{ count($result['messages']) }}</strong><span class="ml-1 text-sm text-slate-600">mensagens</span></div>
        </div>
    </section>
@endif
