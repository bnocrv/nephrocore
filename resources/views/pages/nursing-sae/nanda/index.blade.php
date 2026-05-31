<x-layouts.app title="Catálogo NANDA" active="nursing_sae">
    <div class="space-y-6">
        <header><h1 class="text-2xl font-semibold text-slate-950">Catálogo NANDA</h1><p class="text-sm text-slate-500">Diagnósticos resumidos e adaptados ao contexto de hemodiálise.</p></header>
        <form class="grid gap-3 md:grid-cols-4"><input name="q" value="{{ request('q') }}" class="rounded-md border border-slate-200 px-3 py-2 text-sm" placeholder="Código, título ou palavra-chave"><x-nursing-sae.nanda.nanda-domain-filter :domains="$domains"/><x-nursing-sae.nanda.nanda-class-filter :domains="$domains"/><button class="rounded-md bg-teal-700 px-3 py-2 text-sm font-semibold text-white">Buscar</button></form>
        <div class="grid gap-4 lg:grid-cols-2">@foreach($diagnoses as $diagnosis)<x-nursing-sae.nanda.nanda-diagnosis-card :diagnosis="$diagnosis"/>@endforeach</div>
        {{ $diagnoses->links() }}
    </div>
</x-layouts.app>
