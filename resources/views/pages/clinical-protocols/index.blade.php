<x-layouts.app title="Protocolos clínicos" active="clinical_protocols">
    <div class="space-y-6">
        <header>
            <h1 class="text-2xl font-semibold text-slate-950">Protocolos configurados</h1>
            <p class="text-sm text-slate-500">Protocolos clínicos padronizados, versionados e rastreáveis.</p>
        </header>
        <div class="grid gap-4 lg:grid-cols-2 xl:grid-cols-3">
            @foreach($protocols as $protocol)
                <x-clinical-protocols.clinical-protocol-card :protocol="$protocol"/>
            @endforeach
        </div>
        {{ $protocols->links() }}
    </div>
</x-layouts.app>
