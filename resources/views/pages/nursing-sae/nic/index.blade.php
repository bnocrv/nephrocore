<x-layouts.app title="Catálogo NIC" active="nursing_sae">
    <section class="mx-auto max-w-7xl px-4 py-6">
        <form method="GET" class="mb-4 flex flex-wrap gap-3">
            <input name="q" value="{{ request('q') }}" class="rounded border-slate-300 text-sm" placeholder="Código, título, atividade ou contexto HD">
            <x-nursing-sae.nic.nic-domain-filter :domains="$domains" :selected="request('domain_id')" />
            <x-nursing-sae.nic.nic-class-filter :classes="$classes" :selected="request('class_id')" />
            <button class="rounded bg-slate-900 px-4 py-2 text-sm font-semibold text-white">Buscar</button>
        </form>
        <div class="grid gap-4 md:grid-cols-2">@foreach($interventions as $intervention)<x-nursing-sae.nic.nic-intervention-card :intervention="$intervention" />@endforeach</div>
        <div class="mt-4">{{ $interventions->links() }}</div>
    </section>
</x-layouts.app>
