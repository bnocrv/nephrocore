<x-layouts.app title="Protocolos de consumo" active="consumptions">
    <x-slot:actions>
        <x-ui.button :href="route('consumptions.protocols.create')" icon="plus">Novo protocolo</x-ui.button>
    </x-slot:actions>

    <div class="nc-page-stack">
        <x-ui.page-intro
            icon="clipboard-list"
            title="Protocolos de consumo"
            description="Padronize kits e materiais usados por procedimento sem perder rastreabilidade de estoque."
        />

        <div class="grid gap-3 lg:grid-cols-2">
            @forelse ($protocols as $protocol)
                <a href="{{ route('consumptions.protocols.show', $protocol) }}" class="block">
                    <x-consumptions.protocol-card :protocol="$protocol" />
                </a>
            @empty
                <x-ui.empty-state class="lg:col-span-2" title="Nenhum protocolo cadastrado" description="Crie protocolos para reduzir lançamentos manuais e padronizar consumo por rotina." icon="clipboard-list" />
            @endforelse
        </div>

        {{ $protocols->links() }}
    </div>
</x-layouts.app>
