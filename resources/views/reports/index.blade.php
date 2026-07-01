<x-layouts.admin :title="$title">
    <section class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        @foreach ($reports as [$label, $description])
            <x-ui.card>
                <div class="flex h-full flex-col">
                    <p class="text-xs font-semibold uppercase text-blue-700">Relatório</p>
                    <h2 class="mt-2 text-lg font-bold text-slate-950">{{ $label }}</h2>
                    <p class="mt-2 flex-1 text-sm leading-6 text-slate-600">{{ $description }}</p>
                    <div class="mt-5 flex gap-2">
                        <x-ui.button variant="secondary" class="flex-1">Visualizar</x-ui.button>
                        <x-ui.button variant="ghost" class="flex-1">Exportar futuramente</x-ui.button>
                    </div>
                </div>
            </x-ui.card>
        @endforeach
    </section>
</x-layouts.admin>
