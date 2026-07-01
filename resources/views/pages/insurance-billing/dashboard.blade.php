<x-layouts.app title="Convênios e TISS" active="insurance-billing">
    <div class="space-y-5">
        <x-ui.page-intro eyebrow="Faturamento" title="Convênios e TISS" description="Organize guias, lotes, exportações, glosas e recursos em uma fila financeira auditável." icon="file-text">
            <x-ui.button :href="route('insurance-billing.batches.index')" icon="archive">Lotes</x-ui.button>
            <x-ui.button :href="route('insurance-billing.guides.index')" variant="secondary" icon="file-text">Guias</x-ui.button>
            <x-ui.button :href="route('insurance-billing.glosses.index')" variant="secondary" icon="shield-alert">Glosas</x-ui.button>
        </x-ui.page-intro>
        <div class="grid gap-3 md:grid-cols-4">@foreach($metrics as $key=>$value)<div class="rounded-[var(--nc-radius-md)] border border-slate-200 bg-white p-4"><p class="text-xs font-semibold uppercase text-slate-500">{{str($key)->replace('_',' ')->headline()}}</p><p class="mt-2 text-2xl font-bold text-slate-950">{{$value}}</p></div>@endforeach</div>
    </div>
</x-layouts.app>
